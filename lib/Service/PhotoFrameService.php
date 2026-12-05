<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Service;

use OCA\PhotoFrames\Db\Entry;
use OCA\PhotoFrames\Db\EntryMapper;
use OCA\PhotoFrames\Db\Frame;
use OCA\PhotoFrames\Db\FrameFile;
use OCA\PhotoFrames\Db\FrameFileWithNode;
use OCA\PhotoFrames\Db\FrameMapper;
use OCP\Files\IRootFolder;
use OCP\Files\Node;

/**
 * @psalm-suppress UnusedClass
 */
class PhotoFrameService
{
  private EntryMapper $entryMapper;
  private FrameMapper $frameMapper;
  private IRootFolder $rootFolder;
  private Frame $frame;
  private string $timezone;

  public function __construct(
    EntryMapper $entryMapper,
    FrameMapper $frameMapper,
    IRootFolder $rootFolder,
    Frame $frame,
  ) {
    $this->entryMapper = $entryMapper;
    $this->frameMapper = $frameMapper;
    $this->rootFolder = $rootFolder;
    $this->frame = $frame;
  }

  public function getCurrentFrameFile(): ?FrameFileWithNode
  {
    // Access is checked on save, but a share can be revoked afterwards
    if (!$this->ownerCanAccessAlbum()) {
      return null;
    }

    $latestEntry = $this->entryMapper->getLatestEntry($this->frame->getId());

    if ($latestEntry && !$this->entryExpired($latestEntry)) {
      $latestFrameFile = $this->getFrameFileById($this->frame, $latestEntry->getFileId());
      $latestNode = $latestFrameFile ? $this->getFrameFileNode($latestFrameFile) : null;

      // Skip the current photo if its file can no longer be reached
      if ($latestFrameFile && $latestNode) {
        $currentFrameFile = new FrameFileWithNode($latestFrameFile, $latestNode);
        $currentFrameFile->setExpiresAt($this->getEntryExpiry($latestEntry));
        return $currentFrameFile;
      }
    }

    $pickedFrameFile = $this->pickNewFrameFile();
    if (!$pickedFrameFile) {
      return null;
    }

    $entry = $this->entryMapper->createEntry($pickedFrameFile->getFileId(), $this->frame->getId());
    $pickedFrameFile->setExpiresAt($this->getEntryExpiry($entry));
    return $pickedFrameFile;
  }

  private function ownerCanAccessAlbum(): bool
  {
    return $this->frameMapper->validAlbumForUser($this->frame->getUserUid(), $this->frame->getAlbumId()) !== null;
  }

  private function entryExpired(Entry $entry): bool
  {
    return $this->getEntryExpiry($entry) <= new \DateTime();
  }

  public function getEntryExpiry(Entry $entry)
  {
    $createdAt = (clone $entry->getCreatedAt())->setTimezone($this->frame->getTimezone());

    $startTime = (clone $createdAt)->modify($this->frame->getStartDayAt());
    $endTime = (clone $startTime)->modify($this->frame->getEndDayAt());

    // For "getEndDayAt" 00:00 means in the evening instead of the morning
    if ($this->frame->getEndDayAt() === "00:00") {
      $endTime->modify("+1 day");
    }

    $unit = $this->frame->getRotationUnit();
    $rotations = $this->frame->getRotationsPerUnit();

    $unitStart = null;
    $photoTTL = null;

    switch ($unit) {
      case FrameMapper::ROTATION_UNIT_DAY:
        $unitStart = clone $startTime;
        $photoTTL = ceil(($endTime->getTimestamp() - $startTime->getTimestamp()) / $rotations);
        break;
      case FrameMapper::ROTATION_UNIT_HOUR:
        if ($createdAt <= $startTime) {
          $unitStart = $startTime;
        } else {
          $unitStart = (clone $createdAt)->modify($createdAt->format("G") . ":" . $startTime->format('i'));
          if ($unitStart >= $createdAt) {
            $unitStart->modify("-1 hour");
          }
        }
        $photoTTL = ceil(3600 / $rotations);
        break;
      case FrameMapper::ROTATION_UNIT_MINUTE:
        if ($createdAt <= $startTime) {
          $unitStart = $startTime;
        } else {
          $unitStart = clone $createdAt;
          $unitStart->modify($createdAt->format("G") . ":" . $createdAt->format('i') . ":00");
        }
        $photoTTL = ceil(60 / $rotations);
        break;
    }

    // Starting from the first rotation time, move forward until we are past the entry's creation time
    $rotationTime = (clone $unitStart)->modify("+$photoTTL seconds");
    while ($rotationTime <= $createdAt) {
      $rotationTime->modify("+$photoTTL seconds");
    }

    // If we are past the end of the day, show the image until next day
    if ($rotationTime >= $endTime) {
      $rotationTime = (clone $startTime)->modify('24:00');
    }

    return $rotationTime;
  }

  private function pickNewFrameFile(): ?FrameFileWithNode
  {
    $usedFileIds = $this->entryMapper->getUsedFileIds($this->frame->getId());
    $frameFiles = $this->frameMapper->getFrameFiles($this->frame);
    $availableFrameFiles = array_filter($frameFiles, function ($frameFile) use ($usedFileIds) {
      return !in_array($frameFile->getFileId(), $usedFileIds);
    });

    // Sort frame files
    $sortedFrameFiles = $this->sortFrameFilesBySelectionMethod($availableFrameFiles);
    if ($this->frame->getFavorNewAdditions()) {
      $sortedFrameFiles = $this->favorNewAdditions($sortedFrameFiles);
    }

    // Find the first frame file that has a file node (this is usually just the first)
    foreach ($sortedFrameFiles as $frameFile) {
      $node = $this->getFrameFileNode($frameFile);
      if ($node) {
        return new FrameFileWithNode($frameFile, $node);
      }
    }

    // If none was found, and there are usedFileIds, empty those and try again
    if (count($usedFileIds) > 0) {
      $this->entryMapper->deleteFrameEntries($this->frame->getId());
      return $this->pickNewFrameFile();
    }

    // If there truly are no frame files with file nodes, it means that there's no image to pick
    return null;
  }

  public function favorNewAdditions($frameFiles)
  {
    $newAdditions = [];
    $rest = [];

    $cutAt = (new \DateTime())->modify('-1 week')->getTimestamp();

    foreach ($frameFiles as $frameFile) {
      if ($frameFile->getAddedAtTimestamp() > $cutAt) {
        $newAdditions[] = $frameFile;
      } else {
        $rest[] = $frameFile;
      }
    }

    return array_merge($newAdditions, $rest);
  }

  public function sortFrameFilesBySelectionMethod($frameFiles)
  {
    $selectionMethod = $this->frame->getSelectionMethod();

    switch ($selectionMethod) {
      case FrameMapper::SELECTION_METHOD_LATEST:
      case FrameMapper::SELECTION_METHOD_OLDEST:
        usort($frameFiles, function ($a, $b) {
          $res = $b->getCapturedAtTimestamp() - $a->getCapturedAtTimestamp();
          if ($res === 0) {
            $res = $b->getAddedAtTimestamp() - $a->getAddedAtTimestamp();
          }
          return $res;
        });

        return $selectionMethod === FrameMapper::SELECTION_METHOD_LATEST
          ? $frameFiles
          : array_reverse($frameFiles);

      case FrameMapper::SELECTION_METHOD_RANDOM:
        shuffle($frameFiles);
        return $frameFiles;
    }
  }

  private function getFrameFileById(Frame $frame, int $fileId): ?FrameFile
  {
    return $this->frameMapper->getFrameFileById($frame, $fileId);
  }

  private function getFrameFileNode(FrameFile $frameFile): ?Node
  {
    try {
      $nodes = $this->rootFolder
        ->getUserFolder($frameFile->getUserUid())
        ->getById($frameFile->getFileId());

      return current($nodes) ?: null;
    } catch (\Exception $e) {
      // E.g. the file owner was deleted or their storage is unavailable
      return null;
    }
  }
}

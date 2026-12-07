<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Service;

use OCA\PhotoFrames\Db\Entry;
use OCA\PhotoFrames\Db\EntryMapper;
use OCA\PhotoFrames\Db\Frame;
use OCA\PhotoFrames\Db\SourceMixing;
use OCA\PhotoFrames\Source\FrameSource;
use OCA\PhotoFrames\Source\SourceFile;
use OCA\PhotoFrames\Source\SourceFileWithNode;
use OCP\Files\IRootFolder;
use OCP\Files\Node;
use OCP\IPreview;

/**
 * @psalm-suppress UnusedClass
 */
class PhotoFrameService
{
  private EntryMapper $entryMapper;
  private FileMetadataService $fileMetadataService;
  private IRootFolder $rootFolder;
  private Frame $frame;
  private IPreview $preview;
  /** @var FrameSource[] */
  private array $sources;
  private RotationSchedule $schedule;
  private PhotoOrder $photoOrder;

  /**
   * @param FrameSource[] $sources in position order
   */
  public function __construct(
    EntryMapper $entryMapper,
    FileMetadataService $fileMetadataService,
    IRootFolder $rootFolder,
    IPreview $preview,
    Frame $frame,
    array $sources,
  ) {
    $this->entryMapper = $entryMapper;
    $this->fileMetadataService = $fileMetadataService;
    $this->rootFolder = $rootFolder;
    $this->preview = $preview;
    $this->frame = $frame;
    $this->sources = $sources;
    $this->schedule = new RotationSchedule($frame);
    $this->photoOrder = new PhotoOrder($frame);
  }

  public function getCurrentFrameFile(): ?SourceFileWithNode
  {
    // Availability is checked on every request, as access can be revoked after saving
    $sources = array_values(array_filter($this->sources, fn (FrameSource $source) => $source->isAvailable()));

    $frameId = $this->frame->getId();

    $current = $this->currentFrameFile($this->entryMapper->getLatestEntry($frameId), $sources);
    if ($current) {
      return $current;
    }

    // Switch the photo one request at a time, so concurrent requests don't each pick (and reset) on their own
    return $this->entryMapper->withFrameLock($frameId, function () use ($frameId, $sources): ?SourceFileWithNode {
      // The request that held the lock before us may have switched the photo already
      $latestEntry = $this->entryMapper->getLatestEntry($frameId);
      $current = $this->currentFrameFile($latestEntry, $sources);
      if ($current) {
        return $current;
      }

      $pickedFrameFile = $this->pickNewFrameFile($sources, $latestEntry);
      if (!$pickedFrameFile) {
        return null;
      }

      $entry = $this->entryMapper->createEntry(
        $pickedFrameFile->getFileId(),
        $frameId,
        $pickedFrameFile->getSourceId(),
      );
      $pickedFrameFile->setExpiresAt($this->schedule->getEntryExpiry($entry));
      return $pickedFrameFile;
    });
  }

  /**
   * The entry's photo, if the entry hasn't expired and its photo can still be shown.
   *
   * @param FrameSource[] $sources
   */
  private function currentFrameFile(?Entry $entry, array $sources): ?SourceFileWithNode
  {
    if (!$entry || $this->schedule->isExpired($entry)) {
      return null;
    }

    $frameFile = $this->getEntryFrameFile($entry, $sources);
    $node = $frameFile ? $this->getFrameFileNode($frameFile) : null;
    if (!$frameFile || !$node) {
      return null;
    }

    $this->fileMetadataService->enrich([$frameFile]);
    $current = new SourceFileWithNode($frameFile, $node);
    $current->setExpiresAt($this->schedule->getEntryExpiry($entry));
    return $current;
  }

  public function isDisplayable(SourceFile $frameFile): bool
  {
    $mimeType = $frameFile->getMimeType();
    return str_starts_with($mimeType, 'image/') && $this->preview->isMimeSupported($mimeType);
  }

  /**
   * @param FrameSource[] $sources
   */
  private function getEntryFrameFile(Entry $entry, array $sources): ?SourceFile
  {
    foreach ($sources as $source) {
      if ($source->getId() === $entry->getSourceId()) {
        $frameFile = $source->getFile($entry->getFileId());
        return $frameFile && $this->isDisplayable($frameFile) ? $frameFile : null;
      }
    }
    return null;
  }

  /**
   * @param FrameSource[] $sources available sources in position order
   */
  private function pickNewFrameFile(array $sources, ?Entry $latestEntry): ?SourceFileWithNode
  {
    $latestIndex = -1;
    if ($latestEntry) {
      foreach ($sources as $index => $source) {
        if ($source->getId() === $latestEntry->getSourceId()) {
          $latestIndex = $index;
          break;
        }
      }
    }

    switch ($this->frame->sourceMixing()) {
      case SourceMixing::Alternate:
        $order = $this->rotatedFrom($sources, $latestIndex + 1);
        return $this->pickFromSources($order) ?? $this->pickAfterFrameReset($order);

      case SourceMixing::Sequential:
        $order = $sources;
        if ($latestIndex >= 0) {
          $current = $sources[$latestIndex];
          $picked = $this->choose($this->displayableFiles($current), null);
          if ($picked) {
            return $picked;
          }
          // The current source is exhausted, so it starts over once the others have had their turn
          $this->entryMapper->deleteFrameEntries($this->frame->getId(), [$current->getId()]);
          $order = $this->rotatedFrom($sources, $latestIndex + 1);
        }
        return $this->pickFromSources($order) ?? $this->pickAfterFrameReset($order);

      case SourceMixing::Pool:
        $frameId = $this->frame->getId();
        $candidates = [];
        foreach ($sources as $source) {
          foreach ($this->displayableFiles($source) as $frameFile) {
            // The first source (by position) wins when a file is in several sources
            if (!isset($candidates[$frameFile->getFileId()])) {
              $candidates[$frameFile->getFileId()] = $frameFile;
            }
          }
        }
        return $this->choose(array_values($candidates), function () use ($frameId): bool {
          $this->entryMapper->deleteFrameEntries($frameId);
          return true;
        });
    }
  }

  /**
   * @param FrameSource[] $sources
   * @return FrameSource[]
   */
  private function rotatedFrom(array $sources, int $start): array
  {
    if (count($sources) === 0) {
      return [];
    }
    $start = $start % count($sources);
    return array_merge(array_slice($sources, $start), array_slice($sources, 0, $start));
  }

  /**
   * Last resort for alternate and sequential mixing: the available sources' files can all be held by
   * entries that no available source owns (e.g. a source that was removed or became unavailable).
   *
   * @param FrameSource[] $order
   */
  private function pickAfterFrameReset(array $order): ?SourceFileWithNode
  {
    $frameId = $this->frame->getId();
    if (count($this->entryMapper->getUsedFileIds($frameId)) === 0) {
      return null;
    }
    $this->entryMapper->deleteFrameEntries($frameId);
    return $this->pickFromSources($order, false);
  }

  /**
   * @param FrameSource[] $order
   */
  private function pickFromSources(array $order, bool $allowReset = true): ?SourceFileWithNode
  {
    foreach ($order as $source) {
      $picked = $this->choose(
        $this->displayableFiles($source),
        $allowReset ? fn (): bool => $this->entryMapper->deleteFrameEntries($this->frame->getId(), [$source->getId()]) > 0 : null,
      );
      if ($picked) {
        return $picked;
      }
    }
    return null;
  }

  /**
   * @return SourceFile[]
   */
  private function displayableFiles(FrameSource $source): array
  {
    return array_values(array_filter($source->getFiles(), fn (SourceFile $frameFile) => $this->isDisplayable($frameFile)));
  }

  /**
   * Picks the best reachable file that has not been shown in the current cycle.
   *
   * @param SourceFile[] $candidates
   * @param (callable(): bool)|null $reset starts a new cycle, returns whether anything was reset
   */
  private function choose(array $candidates, ?callable $reset): ?SourceFileWithNode
  {
    $usedFileIds = $this->entryMapper->getUsedFileIds($this->frame->getId());
    $untaken = array_values(array_filter($candidates, function (SourceFile $frameFile) use ($usedFileIds) {
      return !in_array($frameFile->getFileId(), $usedFileIds);
    }));
    $this->fileMetadataService->enrich($untaken);

    // Find the first frame file that has a file node (this is usually just the first)
    foreach ($this->photoOrder->sort($untaken) as $frameFile) {
      $node = $this->getFrameFileNode($frameFile);
      if ($node) {
        return new SourceFileWithNode($frameFile, $node);
      }
    }

    // If none was found, empty the used files of this cycle and try again, once.
    // Pool mixing only resets when something was used; alternate and sequential mixing when something was deleted.
    if ($reset && count($usedFileIds) > 0 && $reset()) {
      return $this->choose($candidates, null);
    }

    return null;
  }

  private function getFrameFileNode(SourceFile $frameFile): ?Node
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

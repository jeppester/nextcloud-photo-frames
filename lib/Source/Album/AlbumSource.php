<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Source\Album;

use OCA\PhotoFrames\Db\Frame;
use OCA\PhotoFrames\Db\Source;
use OCA\PhotoFrames\Source\FrameSource;
use OCA\PhotoFrames\Source\SourceFile;

class AlbumSource implements FrameSource
{
  private Source $source;
  private Frame $frame;
  private AlbumMapper $albumMapper;
  private bool $albumLoaded = false;
  private ?Album $album = null;

  public function __construct(Source $source, Frame $frame, AlbumMapper $albumMapper)
  {
    $this->source = $source;
    $this->frame = $frame;
    $this->albumMapper = $albumMapper;
  }

  public function getId(): int
  {
    return $this->source->getId();
  }

  public function getAlbumId(): int
  {
    return $this->source->getAlbumId();
  }

  /**
   * The album as seen by the frame owner; null if deleted or no longer shared with them.
   */
  private function getAlbum(): ?Album
  {
    if (!$this->albumLoaded) {
      $this->album = $this->albumMapper->findAvailableAlbum($this->frame->getUserUid(), $this->getAlbumId());
      $this->albumLoaded = true;
    }
    return $this->album;
  }

  public function isAvailable(): bool
  {
    return $this->getAlbum() !== null;
  }

  public function getFiles(): array
  {
    return array_map(
      fn (AlbumFile $albumFile) => $this->toSourceFile($albumFile),
      $this->albumMapper->getFiles($this->getAlbumId()),
    );
  }

  public function getFile(int $fileId): ?SourceFile
  {
    $albumFile = $this->albumMapper->getFiles($this->getAlbumId(), [$fileId])[0] ?? null;
    return $albumFile ? $this->toSourceFile($albumFile) : null;
  }

  /**
   * The mtime stands in for the captured date until metadata says otherwise.
   */
  private function toSourceFile(AlbumFile $albumFile): SourceFile
  {
    return new SourceFile(
      $this->getId(),
      $albumFile->getFileId(),
      $albumFile->getOwnerUid(),
      $albumFile->getMimeType(),
      $albumFile->getAddedAtTimestamp(),
      $albumFile->getModifiedAtTimestamp(),
    );
  }

  public function getLabel(): string
  {
    return $this->getAlbum()?->getTitle() ?? '(unavailable album)';
  }
}

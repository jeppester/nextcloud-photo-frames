<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Source\Album;

/**
 * A file in a Photos app album, as stored in the album tables.
 */
class AlbumFile
{
  public function __construct(
    public readonly int $fileId,
    public readonly string $ownerUid,
    public readonly string $mimeType,
    public readonly int $addedAtTimestamp,
    public readonly int $modifiedAtTimestamp,
  ) {
  }

  public function getFileId(): int
  {
    return $this->fileId;
  }

  public function getOwnerUid(): string
  {
    return $this->ownerUid;
  }

  public function getMimeType(): string
  {
    return $this->mimeType;
  }

  /** When the file was added to the album. */
  public function getAddedAtTimestamp(): int
  {
    return $this->addedAtTimestamp;
  }

  /** The file's mtime. */
  public function getModifiedAtTimestamp(): int
  {
    return $this->modifiedAtTimestamp;
  }
}

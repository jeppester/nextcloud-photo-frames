<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Tests\Fakes;

use OCA\PhotoFrames\Source\FrameSource;
use OCA\PhotoFrames\Source\SourceFile;

class FakeSource implements FrameSource
{
  /** @var SourceFile[] */
  private array $files;

  /**
   * @param SourceFile[] $files copied with this source's id, whatever id they were given
   */
  public function __construct(private int $id, array $files, private bool $available = true)
  {
    $this->files = array_map(fn (SourceFile $file) => new SourceFile(
      $id,
      $file->getFileId(),
      $file->getUserUid(),
      $file->getMimeType(),
      $file->getAddedAtTimestamp(),
      $file->getCapturedAtTimestamp(),
      $file->getPlace(),
    ), $files);
  }

  public function setAvailable(bool $available): void
  {
    $this->available = $available;
  }

  public function getId(): int
  {
    return $this->id;
  }

  public function isAvailable(): bool
  {
    return $this->available;
  }

  public function getFiles(): array
  {
    return $this->files;
  }

  public function getFile(int $fileId): ?SourceFile
  {
    foreach ($this->files as $file) {
      if ($file->getFileId() === $fileId) {
        return $file;
      }
    }
    return null;
  }

  public function getLabel(): string
  {
    return 'Fake ' . $this->id;
  }
}

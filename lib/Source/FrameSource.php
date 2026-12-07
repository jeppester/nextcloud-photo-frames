<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Source;

/**
 * Something a frame draws its photos from (an album today, a folder later).
 */
interface FrameSource
{
  /** The id of the stored source row. */
  public function getId(): int;

  /** Whether the frame owner can still access the underlying content. */
  public function isAvailable(): bool;

  /**
   * @return SourceFile[] each tagged with this source's id
   */
  public function getFiles(): array;

  public function getFile(int $fileId): ?SourceFile;

  public function getLabel(): string;
}

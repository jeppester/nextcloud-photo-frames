<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Service;

use OCA\PhotoFrames\Db\Frame;
use OCA\PhotoFrames\Source\SourceFile;

/**
 * The order a frame's candidate photos are tried in: by selection method, optionally with recent additions first.
 */
class PhotoOrder
{
  public function __construct(private Frame $frame)
  {
  }

  /**
   * @param SourceFile[] $files
   * @return SourceFile[]
   */
  public function sort(array $files): array
  {
    $sorted = $this->frame->selectionMethod()->sort($files);
    return $this->frame->getFavorNewAdditions() ? self::favorNewAdditions($sorted) : $sorted;
  }

  /**
   * Moves files added in the last week to the front, keeping the order within both groups.
   *
   * @param SourceFile[] $files
   * @return SourceFile[]
   */
  public static function favorNewAdditions(array $files): array
  {
    $newAdditions = [];
    $rest = [];

    $cutAt = (new \DateTime())->modify('-1 week')->getTimestamp();

    foreach ($files as $file) {
      if ($file->getAddedAtTimestamp() > $cutAt) {
        $newAdditions[] = $file;
      } else {
        $rest[] = $file;
      }
    }

    return array_merge($newAdditions, $rest);
  }
}

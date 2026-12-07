<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Db;

use OCA\PhotoFrames\Source\SourceFile;

/**
 * The order a frame shows its photos in.
 */
enum SelectionMethod: string
{
  case Latest = 'latest';
  case Oldest = 'oldest';
  case Random = 'random';

  public static function parse(mixed $raw): self
  {
    return is_string($raw) ? (self::tryFrom($raw) ?? self::Latest) : self::Latest;
  }

  /**
   * @param SourceFile[] $files
   * @return SourceFile[]
   */
  public function sort(array $files): array
  {
    if ($this === self::Random) {
      shuffle($files);
      return $files;
    }

    // Latest first: captured descending, ties broken by added descending
    usort($files, function (SourceFile $a, SourceFile $b) {
      $res = $b->getCapturedAtTimestamp() - $a->getCapturedAtTimestamp();
      if ($res === 0) {
        $res = $b->getAddedAtTimestamp() - $a->getAddedAtTimestamp();
      }
      return $res;
    });

    return $this === self::Latest ? $files : array_reverse($files);
  }
}

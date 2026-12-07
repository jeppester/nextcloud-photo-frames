<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Db;

/**
 * How a frame with several sources takes turns between them.
 */
enum SourceMixing: string
{
  /** All sources' files are combined into one pool */
  case Pool = 'pool';
  /** One photo from each source in turn */
  case Alternate = 'alternate';
  /** All photos of a source before moving on to the next */
  case Sequential = 'sequential';

  /**
   * Unknown or missing values fall back to pool, which is how frames behaved before mixing existed.
   */
  public static function parse(mixed $raw): self
  {
    return is_string($raw) ? (self::tryFrom($raw) ?? self::Pool) : self::Pool;
  }
}

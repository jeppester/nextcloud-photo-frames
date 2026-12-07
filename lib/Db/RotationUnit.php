<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Db;

/**
 * The period a frame's "rotations per unit" is counted in.
 */
enum RotationUnit: string
{
  case Minute = 'minute';
  case Hour = 'hour';
  case Day = 'day';

  public static function parse(mixed $raw): self
  {
    return is_string($raw) ? (self::tryFrom($raw) ?? self::Hour) : self::Hour;
  }
}

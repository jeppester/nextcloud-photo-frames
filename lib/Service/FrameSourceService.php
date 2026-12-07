<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Service;

use OCA\PhotoFrames\Db\Frame;
use OCA\PhotoFrames\Db\Source;
use OCA\PhotoFrames\Db\SourceMapper;
use OCA\PhotoFrames\Source\Album\AlbumMapper;
use OCA\PhotoFrames\Source\Album\AlbumSource;
use OCA\PhotoFrames\Source\FrameSource;

class FrameSourceService
{
  private SourceMapper $sourceMapper;
  private AlbumMapper $albumMapper;

  public function __construct(SourceMapper $sourceMapper, AlbumMapper $albumMapper)
  {
    $this->sourceMapper = $sourceMapper;
    $this->albumMapper = $albumMapper;
  }

  /**
   * @param Source[]|null $rows Already-loaded rows for the frame; loaded when null
   * @return FrameSource[] in position order
   */
  public function forFrame(Frame $frame, ?array $rows = null): array
  {
    return array_map(
      fn(Source $source) => new AlbumSource($source, $frame, $this->albumMapper),
      $rows ?? $this->sourceMapper->findByFrameId($frame->getId()),
    );
  }

  /**
   * Turns posted form data into unsaved Source objects, in posted order.
   *
   * @return Source[]
   */
  public static function parseSources(mixed $raw): array
  {
    if (!is_array($raw)) {
      return [];
    }

    $result = [];
    foreach ($raw as $item) {
      if (!is_array($item)) {
        continue;
      }

      $source = new Source();
      if (self::isDigits($item['id'] ?? null)) {
        $source->setId((int) $item['id']);
      } elseif (self::isDigits($item['albumId'] ?? null)) {
        $source->setAlbumId((int) $item['albumId']);
      } else {
        continue;
      }
      $source->setPosition(count($result));
      $result[] = $source;
    }
    return $result;
  }

  /**
   * Sources with ids that don't belong to the frame are dropped by the upsert
   *
   * @param Source[] $desired
   * @throws \InvalidArgumentException
   */
  public function validate(string $userId, array $desired): void
  {
    if (count($desired) === 0) {
      throw new \InvalidArgumentException('A frame needs at least one source');
    }

    foreach ($desired as $source) {
      if ($source->getId() === null && !$this->albumMapper->isAccessibleBy($userId, (int) $source->getAlbumId())) {
        throw new \InvalidArgumentException('Album not available');
      }
    }
  }

  private static function isDigits(mixed $value): bool
  {
    return (is_string($value) || is_int($value)) && ctype_digit((string) $value);
  }
}

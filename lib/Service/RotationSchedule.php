<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Service;

use OCA\PhotoFrames\Db\Entry;
use OCA\PhotoFrames\Db\Frame;
use OCA\PhotoFrames\Db\RotationUnit;

/**
 * When a frame's photo is due to change, from its rotation settings and active hours.
 */
class RotationSchedule
{
  public function __construct(private Frame $frame)
  {
  }

  public function isExpired(Entry $entry): bool
  {
    return $this->getEntryExpiry($entry) <= new \DateTime();
  }

  public function getEntryExpiry(Entry $entry): \DateTime
  {
    $createdAt = (clone $entry->getCreatedAt())->setTimezone($this->frame->getTimezone());

    $startTime = (clone $createdAt)->modify($this->frame->getStartDayAt());
    $endTime = (clone $startTime)->modify($this->frame->getEndDayAt());

    // For "getEndDayAt" 00:00 means in the evening instead of the morning
    if ($this->frame->getEndDayAt() === "00:00") {
      $endTime->modify("+1 day");
    }

    $rotations = $this->frame->getRotationsPerUnit();

    switch ($this->frame->rotationUnit()) {
      case RotationUnit::Day:
        $unitStart = clone $startTime;
        $photoTTL = ceil(($endTime->getTimestamp() - $startTime->getTimestamp()) / $rotations);
        break;
      case RotationUnit::Hour:
        if ($createdAt <= $startTime) {
          $unitStart = $startTime;
        } else {
          $unitStart = (clone $createdAt)->modify($createdAt->format("G") . ":" . $startTime->format('i'));
          if ($unitStart >= $createdAt) {
            $unitStart->modify("-1 hour");
          }
        }
        $photoTTL = ceil(3600 / $rotations);
        break;
      case RotationUnit::Minute:
        if ($createdAt <= $startTime) {
          $unitStart = $startTime;
        } else {
          $unitStart = clone $createdAt;
          $unitStart->modify($createdAt->format("G") . ":" . $createdAt->format('i') . ":00");
        }
        $photoTTL = ceil(60 / $rotations);
        break;
    }

    // Starting from the first rotation time, move forward until we are past the entry's creation time
    $rotationTime = (clone $unitStart)->modify("+$photoTTL seconds");
    while ($rotationTime <= $createdAt) {
      $rotationTime->modify("+$photoTTL seconds");
    }

    // If we are past the end of the day, show the image until next day
    if ($rotationTime >= $endTime) {
      $rotationTime = (clone $startTime)->modify('24:00');
    }

    return $rotationTime;
  }
}

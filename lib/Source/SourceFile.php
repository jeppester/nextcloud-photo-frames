<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Source;

/**
 * A file offered by one of a frame's sources, tagged with the id of that source.
 */
class SourceFile implements \JsonSerializable
{
  public readonly int $sourceId;
  public readonly int $fileId;
  public readonly string $userUid;
  public readonly string $mimeType;
  public readonly int $addedAtTimestamp;
  public int $capturedAtTimestamp;
  public ?string $place;
  public \DateTime $expiresAt;

  public function __construct(int $sourceId, int $fileId, string $userUid, string $mimeType, int $addedAtTimestamp, int $capturedAtTimestamp, ?string $place = null)
  {
    $this->sourceId = $sourceId;
    $this->fileId = $fileId;
    $this->userUid = $userUid;
    $this->mimeType = $mimeType;
    $this->addedAtTimestamp = $addedAtTimestamp;
    $this->capturedAtTimestamp = $capturedAtTimestamp;
    $this->place = $place;
  }

  public function getSourceId(): int
  {
    return $this->sourceId;
  }

  public function getFileId(): int
  {
    return $this->fileId;
  }

  public function getUserUid(): string
  {
    return $this->userUid;
  }

  public function getMimeType(): string
  {
    return $this->mimeType;
  }

  public function getAddedAtTimestamp(): int
  {
    return $this->addedAtTimestamp;
  }

  public function getCapturedAtTimestamp(): int
  {
    return $this->capturedAtTimestamp;
  }

  public function getPlace(): ?string
  {
    return $this->place;
  }

  public function setCapturedAtTimestamp(int $capturedAtTimestamp): void
  {
    $this->capturedAtTimestamp = $capturedAtTimestamp;
  }

  public function setPlace(?string $place): void
  {
    $this->place = $place;
  }

  public function setExpiresAt(\DateTime $expiresAt)
  {
    $this->expiresAt = $expiresAt;
  }


  public function getExpiresAt()
  {
    return $this->expiresAt;
  }

  public function getExpiresHeader()
  {
    $gmt = new \DateTimeZone('GMT');
    $expiresGMT = (clone $this->expiresAt)->setTimezone($gmt);
    return $expiresGMT->format(\DateTimeInterface::RFC7231);
  }

  public function jsonSerialize()
  {
    return [
      "expiresAt" => $this->expiresAt?->format(format: \DateTimeInterface::ISO8601),
      "capturedAtTimestamp" => $this->capturedAtTimestamp,
    ];
  }
}

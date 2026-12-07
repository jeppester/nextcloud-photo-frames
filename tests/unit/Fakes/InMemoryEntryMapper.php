<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Tests\Fakes;

use OCA\PhotoFrames\Db\Entry;
use OCA\PhotoFrames\Db\EntryMapper;

class InMemoryEntryMapper extends EntryMapper
{
  /** @var Entry[] */
  private array $entries = [];
  private int $nextId = 1;
  public int $lockCount = 0;
  /** @var (callable(): void)|null */
  private $onLock = null;

  public function __construct()
  {
    // Deliberately no parent constructor: there is no database
  }

  public function getLatestEntry(int $frameId): ?Entry
  {
    $latest = null;
    foreach ($this->entries as $entry) {
      if ($entry->getFrameId() === $frameId) {
        $latest = $entry;
      }
    }
    return $latest;
  }

  public function withFrameLock(int $frameId, callable $callback): mixed
  {
    $this->lockCount++;
    if ($this->onLock) {
      $hook = $this->onLock;
      $this->onLock = null;
      $hook();
    }
    return $callback();
  }

  /**
   * Runs $hook once, when the next caller gets the lock: simulates a request that held it before them.
   */
  public function onLock(callable $hook): void
  {
    $this->onLock = $hook;
  }

  public function getUsedFileIds(int $frameId): array
  {
    $ids = [];
    foreach ($this->entries as $entry) {
      if ($entry->getFrameId() === $frameId) {
        $ids[] = $entry->getFileId();
      }
    }
    return $ids;
  }

  public function createEntry(int $fileId, int $frameId, int $sourceId): Entry
  {
    $entry = new Entry();
    $entry->setId($this->nextId++);
    $entry->setFileId($fileId);
    $entry->setFrameId($frameId);
    $entry->setSourceId($sourceId);
    $entry->setCreatedAt(new \DateTime());
    $this->entries[] = $entry;
    return $entry;
  }

  public function deleteFrameEntries(int $frameId, ?array $sourceIds = null): int
  {
    $before = count($this->entries);
    $this->entries = array_values(array_filter(
      $this->entries,
      fn (Entry $entry) => $entry->getFrameId() !== $frameId
        || ($sourceIds !== null && !in_array($entry->getSourceId(), $sourceIds, true))
    ));
    return $before - count($this->entries);
  }

  public function expireAll(): void
  {
    foreach ($this->entries as $entry) {
      $entry->setCreatedAt((new \DateTime())->modify('-2 days'));
    }
  }

  /** @return Entry[] */
  public function all(): array
  {
    return $this->entries;
  }
}

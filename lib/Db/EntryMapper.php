<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Db;

use DateTime;
use OCP\AppFramework\Db\QBMapper;
use OCP\DB\Exception;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

class EntryMapper extends QBMapper
{
  public function __construct(IDBConnection $db)
  {
    parent::__construct($db, 'photo_frames_entries', Entry::class);
  }

  /**
   * @param string $frameId
   * @return Entry
   */
  public function getLatestEntry(int $frameId): ?Entry
  {
    $qb = $this->db->getQueryBuilder();

    $qb->select('*')
      ->from($this->getTableName())
      ->where(
        $qb->expr()->eq('frame_id', $qb->createNamedParameter($frameId, IQueryBuilder::PARAM_INT))
      )
      ->orderBy('id', 'desc')
      ->setMaxResults(1);

    $entities = $this->findEntities($qb);
    return count($entities) > 0 ? $entities[0] : null;
  }

  /**
   * Runs $callback in a transaction holding a lock on the frame's row, so concurrent requests for the same
   * frame change its entries one at a time.
   *
   * The lock is a no-op UPDATE, as `forUpdate()` needs Nextcloud 32.0.7. Nextcloud runs transactions at
   * READ COMMITTED, so a request that waited for the lock sees the entries the previous holder committed.
   *
   * @template T
   * @param callable(): T $callback
   * @return T
   * @throws \Throwable whatever $callback throws, after rolling back
   */
  public function withFrameLock(int $frameId, callable $callback): mixed
  {
    $this->db->beginTransaction();
    try {
      // Matches no row if the frame was just deleted; then there is nothing to serialise
      $this->db->executeStatement('UPDATE `*PREFIX*photo_frames_frames` SET `id` = `id` WHERE `id` = ?', [$frameId]);
      $result = $callback();
      $this->db->commit();
      return $result;
    } catch (\Throwable $e) {
      $this->db->rollBack();
      throw $e;
    }
  }

  /**
   * @param string $frameId
   * @return integer[]
   */
  public function getUsedFileIds(int $frameId): array
  {
    $qb = $this->db->getQueryBuilder();

    $qb->select('file_id')
      ->from($this->getTableName())
      ->where(
        $qb->expr()->eq('frame_id', $qb->createNamedParameter($frameId, IQueryBuilder::PARAM_INT))
      );

    return array_map(function ($entity) {
      return $entity->getFileId();
    }, $this->findEntities($qb));
  }

  /**
   * @param int $fileId
   * @param int $frameId
   * @param int $sourceId
   * @return Entry
   * @throws Exception
   */
  public function createEntry(int $fileId, int $frameId, int $sourceId): Entry
  {
    $entry = new Entry();
    $entry->setFileId($fileId);
    $entry->setFrameId($frameId);
    $entry->setSourceId($sourceId);
    $timestamp = new DateTime();
    $entry->setCreatedAt($timestamp);

    return $this->insert($entry);
  }

  /**
   * Deletes the frame's entries, or only those belonging to $sourceIds.
   *
   * @param int $frameId
   * @param int[]|null $sourceIds null deletes all of the frame's entries; an empty array deletes nothing
   * @return int Number of deleted rows
   * @throws Exception
   */
  public function deleteFrameEntries(int $frameId, ?array $sourceIds = null): int
  {
    if ($sourceIds === []) {
      return 0;
    }

    $qb = $this->db->getQueryBuilder();

    $qb->delete($this->getTableName())
      ->where(
        $qb->expr()->eq('frame_id', $qb->createNamedParameter($frameId, IQueryBuilder::PARAM_INT))
      );
    if ($sourceIds !== null) {
      $qb->andWhere(
        $qb->expr()->in('source_id', $qb->createNamedParameter(array_values($sourceIds), IQueryBuilder::PARAM_INT_ARRAY))
      );
    }
    return $qb->executeStatement();
  }
}

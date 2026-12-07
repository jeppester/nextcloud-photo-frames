<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Db;

use OCP\AppFramework\Db\QBMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * @template-extends QBMapper<Source>
 */
class SourceMapper extends QBMapper
{
  private EntryMapper $entryMapper;

  public function __construct(IDBConnection $db, EntryMapper $entryMapper)
  {
    $this->entryMapper = $entryMapper;
    parent::__construct($db, 'photo_frames_sources', Source::class);
  }

  /**
   * @param int $frameId
   * @return Source[]
   */
  public function findByFrameId(int $frameId): array
  {
    $qb = $this->db->getQueryBuilder();

    $qb->select('*')
      ->from($this->getTableName())
      ->where(
        $qb->expr()->eq('frame_id', $qb->createNamedParameter($frameId, IQueryBuilder::PARAM_INT))
      )
      ->orderBy('position', 'asc');

    return $this->findEntities($qb);
  }

  /**
   * @param int[] $frameIds
   * @return array<int, Source[]> keyed by frame id, each list ordered by position
   */
  public function findByFrameIds(array $frameIds): array
  {
    if (count($frameIds) === 0) {
      return [];
    }

    $qb = $this->db->getQueryBuilder();

    $qb->select('*')
      ->from($this->getTableName())
      ->where(
        $qb->expr()->in('frame_id', $qb->createNamedParameter(array_values($frameIds), IQueryBuilder::PARAM_INT_ARRAY))
      )
      ->orderBy('position', 'asc');

    $result = [];
    foreach ($this->findEntities($qb) as $source) {
      $result[$source->getFrameId()][] = $source;
    }
    return $result;
  }

  /**
   * Makes the frame's stored sources match the posted ones.
   *
   * @param int $frameId
   * @param Source[] $desired Posted sources in display order
   * @return void
   * @throws \Throwable
   */
  public function upsertFrameSources(int $frameId, array $desired): void
  {
    $plan = self::planSync($this->findByFrameId($frameId), $desired);
    self::assertPlanKeepsSource($plan);

    $this->db->beginTransaction();
    try {
      foreach ($plan['update'] as $source) {
        $this->update($source);
      }
      foreach ($plan['insert'] as $source) {
        $source->setFrameId($frameId);
        $this->insert($source);
      }
      // The removed sources' entries go first, so none are left pointing at a deleted source
      $this->entryMapper->deleteFrameEntries(
        $frameId,
        array_map(fn (Source $source) => $source->getId(), $plan['delete'])
      );
      foreach ($plan['delete'] as $source) {
        $this->delete($source);
      }
      $this->db->commit();
    } catch (\Throwable $e) {
      $this->db->rollBack();
      throw $e;
    }
  }

  /**
   * @param Source[] $existing Rows currently stored for the frame
   * @param Source[] $desired Posted sources in display order
   * @return array{update: Source[], insert: Source[], delete: Source[]}
   */
  public static function planSync(array $existing, array $desired): array
  {
    $existingById = [];
    foreach ($existing as $source) {
      $existingById[$source->getId()] = $source;
    }

    $update = [];
    $insert = [];
    $keptIds = [];
    foreach ($desired as $source) {
      $id = $source->getId();
      if ($id === null) {
        $insert[] = $source;
      } elseif (isset($existingById[$id]) && !isset($keptIds[$id])) {
        $row = $existingById[$id];
        $row->setPosition($source->getPosition());
        $update[] = $row;
        $keptIds[$id] = true;
      }
    }

    $delete = [];
    foreach ($existing as $source) {
      if (!isset($keptIds[$source->getId()])) {
        $delete[] = $source;
      }
    }

    return ['update' => $update, 'insert' => $insert, 'delete' => $delete];
  }

  /**
   * @param array{update: Source[], insert: Source[], delete: Source[]} $plan
   * @throws \InvalidArgumentException when applying the plan would leave the frame without sources
   */
  public static function assertPlanKeepsSource(array $plan): void
  {
    if (count($plan['update']) + count($plan['insert']) === 0) {
      throw new \InvalidArgumentException('A frame needs at least one source');
    }
  }
}

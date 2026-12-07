<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\DB\Types;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Multi-source frames, step A: add the sources table, frames.source_mixing and
 * entries.source_id (indexed with frame_id, replacing the frame_id index), and
 * move each frame's album into a source row.
 */
class Version011000Date20261206000000 extends SimpleMigrationStep
{
  public function __construct(private IDBConnection $db)
  {
  }

  /**
   * @param IOutput $output
   * @param Closure(): ISchemaWrapper $schemaClosure
   * @param array $options
   * @return null|ISchemaWrapper
   */
  public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper
  {
    /** @var ISchemaWrapper $schema */
    $schema = $schemaClosure();

    if (!$schema->hasTable('photo_frames_sources')) {
      $table = $schema->createTable('photo_frames_sources');
      $table->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true]);
      $table->addColumn('frame_id', Types::BIGINT, ['notnull' => true]);
      $table->addColumn('album_id', Types::BIGINT, ['notnull' => true]);
      $table->addColumn('position', Types::INTEGER, ['notnull' => true, 'default' => 0]);
      $table->setPrimaryKey(['id']);
      $table->addIndex(['frame_id'], 'pf_sources_frame_id');
    }

    $frames = $schema->getTable('photo_frames_frames');
    if (!$frames->hasColumn('source_mixing')) {
      $frames->addColumn('source_mixing', Types::STRING, [
        'length' => 16,
        'notnull' => true,
        'default' => 'pool',
      ]);
    }

    $entries = $schema->getTable('photo_frames_entries');
    if (!$entries->hasColumn('source_id')) {
      $entries->addColumn('source_id', Types::BIGINT, ['notnull' => false]);
    }
    // Entries are always deleted per frame, sometimes narrowed to some of its sources
    if (!$entries->hasIndex('pf_entries_frame_source')) {
      $entries->addIndex(['frame_id', 'source_id'], 'pf_entries_frame_source');
    }
    // Superseded: pf_entries_frame_source starts with frame_id, so it serves frame-only lookups too
    if ($entries->hasIndex('frame_id')) {
      $entries->dropIndex('frame_id');
    }

    return $schema;
  }

  /**
   * @param IOutput $output
   * @param Closure(): ISchemaWrapper $schemaClosure
   * @param array $options
   */
  public function postSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void
  {
    $select = $this->db->getQueryBuilder();
    $select->select('id', 'album_id')
      ->from('photo_frames_frames')
      ->where($select->expr()->isNotNull('album_id'))
      ->andWhere($select->expr()->gt('album_id', $select->createNamedParameter(0, IQueryBuilder::PARAM_INT)));
    $result = $select->executeQuery();
    $frames = $result->fetchAll();
    $result->closeCursor();

    foreach ($frames as $frame) {
      $frameId = (int)$frame['id'];

      $check = $this->db->getQueryBuilder();
      $check->select('id')
        ->from('photo_frames_sources')
        ->where($check->expr()->eq('frame_id', $check->createNamedParameter($frameId, IQueryBuilder::PARAM_INT)))
        ->setMaxResults(1);
      $existing = $check->executeQuery();
      $hasSource = $existing->fetch() !== false;
      $existing->closeCursor();
      if ($hasSource) {
        continue;
      }

      $insert = $this->db->getQueryBuilder();
      $insert->insert('photo_frames_sources')
        ->values([
          'frame_id' => $insert->createNamedParameter($frameId, IQueryBuilder::PARAM_INT),
          'album_id' => $insert->createNamedParameter((int)$frame['album_id'], IQueryBuilder::PARAM_INT),
          'position' => $insert->createNamedParameter(0, IQueryBuilder::PARAM_INT),
        ]);
      $insert->executeStatement();
      $sourceId = $insert->getLastInsertId();

      $update = $this->db->getQueryBuilder();
      $update->update('photo_frames_entries')
        ->set('source_id', $update->createNamedParameter($sourceId, IQueryBuilder::PARAM_INT))
        ->where($update->expr()->eq('frame_id', $update->createNamedParameter($frameId, IQueryBuilder::PARAM_INT)))
        ->andWhere($update->expr()->isNull('source_id'));
      $update->executeStatement();
    }
  }
}

<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Multi-source frames, step B: every entry now belongs to a source, and the
 * frame's album has moved into the sources table, so frames.album_id is dropped.
 */
class Version011000Date20261206000001 extends SimpleMigrationStep
{
  public function __construct(private IDBConnection $db)
  {
  }

  /**
   * Entries that step A could not attach to a source are orphans.
   *
   * @param IOutput $output
   * @param Closure(): ISchemaWrapper $schemaClosure
   * @param array $options
   */
  public function preSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void
  {
    $delete = $this->db->getQueryBuilder();
    $delete->delete('photo_frames_entries')
      ->where($delete->expr()->isNull('source_id'));
    $delete->executeStatement();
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

    $frames = $schema->getTable('photo_frames_frames');
    if ($frames->hasColumn('album_id')) {
      $frames->dropColumn('album_id');
    }

    $entries = $schema->getTable('photo_frames_entries');
    $entries->getColumn('source_id')->setNotnull(true);

    return $schema;
  }
}

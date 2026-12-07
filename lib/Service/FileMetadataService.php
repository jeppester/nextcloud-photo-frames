<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Service;

use Exception;
use OCA\PhotoFrames\Source\SourceFile;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\FilesMetadata\IFilesMetadataManager;
use OCP\IDBConnection;

/**
 * Reads photo metadata (captured date and place) from Nextcloud's file metadata and, when installed, Memories.
 */
class FileMetadataService
{
  private const CHUNK_SIZE = 500;

  private IDBConnection $connection;
  private IFilesMetadataManager $metadataManager;

  public function __construct(IDBConnection $connection, IFilesMetadataManager $metadataManager)
  {
    $this->connection = $connection;
    $this->metadataManager = $metadataManager;
  }

  /**
   * Fills in the captured date (when known) and place from file metadata and Memories.
   *
   * @param SourceFile[] $sourceFiles
   */
  public function enrich(array $sourceFiles): void
  {
    $fileIds = array_map(fn(SourceFile $file) => $file->getFileId(), $sourceFiles);
    $metadatas = $this->getMetadataForImages($fileIds);

    foreach ($sourceFiles as $sourceFile) {
      $metadata = $metadatas[$sourceFile->getFileId()];
      if ($metadata['capturedAt'] !== null) {
        $sourceFile->setCapturedAtTimestamp((int) $metadata['capturedAt']);
      }
      $sourceFile->setPlace($metadata['place']);
    }
  }

  private function getMetadataForImages(array $fileIds)
  {
    $ncDatas = [];
    foreach (array_chunk($fileIds, self::CHUNK_SIZE) as $fileIdsChunk) {
      $ncDatas += $this->metadataManager->getMetadataForFiles($fileIdsChunk);
    }
    $memoriesDatas = $this->getMemoriesDataForImages($fileIds);

    $result = [];
    foreach ($fileIds as $id) {
      $capturedAt = null;
      $place = null;

      $ncData = $ncDatas[$id] ?? null;
      $memoriesData = $memoriesDatas[$id] ?? null;

      // Prefer captured date from memories
      if (isset($memoriesData['exif']['DateTimeEpoch'])) {
        $capturedAt = $memoriesData['exif']['DateTimeEpoch'];
      } else if ($ncData?->hasKey('photos-original_date_time')) {
        $capturedAt = $ncData->getInt("photos-original_date_time");
      }

      // Prefer place from photos
      if ($ncData?->hasKey('photos-place')) {
        $place = $ncData->getString("photos-place");
      } else if (isset($memoriesData['place']['name'])) {
        $place = $memoriesData['place']['name'];
      }

      $result[$id] = [
        'capturedAt' => $capturedAt,
        'place' => $place,
      ];
    }

    return $result;
  }

  private function getMemoriesDataForImages(array $fileIds)
  {
    $result = [];

    if (!$this->connection->tableExists("memories")) {
      return $result;
    }

    // Exif data
    try {
      foreach (array_chunk($fileIds, self::CHUNK_SIZE) as $fileIdsChunk) {
        $query = $this->connection->getQueryBuilder();
        $query->select("fileid", "exif")
          ->from("memories")
          ->where($query->expr()->in('fileid', $query->createNamedParameter($fileIdsChunk, IQueryBuilder::PARAM_INT_ARRAY)));
        $rows = $query->executeQuery()->fetchAll();

        foreach ($rows as $row) {
          $resultRow = $result[$row['fileid']] ?? [];
          $resultRow['exif'] = json_decode($row['exif'], true);
          $result[$row['fileid']] = $resultRow;
        }
      }
    } catch (Exception $error) {
    }

    // Places data
    if (
      !$this->connection->tableExists("memories_places") ||
      !$this->connection->tableExists('memories_planet')
    ) {
      return $result;
    }
    try {
      foreach (array_chunk($fileIds, self::CHUNK_SIZE) as $fileIdsChunk) {
        $query = $this->connection->getQueryBuilder();
        $query->select("memories.fileid", "planet.name", "planet.other_names")
          ->from("memories", 'memories')
          ->innerJoin('memories', 'memories_places', 'places', $query->expr()->eq('memories.fileid', 'places.fileid'))
          ->innerJoin('places', 'memories_planet', 'planet', $query->expr()->eq('places.osm_id', 'planet.osm_id'))
          ->andWhere($query->expr()->in('memories.fileid', $query->createNamedParameter($fileIdsChunk, IQueryBuilder::PARAM_INT_ARRAY)))
          ->andWhere($query->expr()->eq('places.mark', $query->createNamedParameter(true, IQueryBuilder::PARAM_BOOL)));
        $rows = $query->executeQuery()->fetchAll();
        foreach ($rows as $row) {
          $resultRow = $result[$row['fileid']] ?? [];
          $resultRow['place'] = $row;
          $result[$row['fileid']] = $resultRow;
        }
      }
    } catch (Exception $error) {
    }

    return $result;
  }
}

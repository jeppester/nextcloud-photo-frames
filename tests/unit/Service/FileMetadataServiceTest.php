<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Tests\Service;

use OCA\PhotoFrames\Service\FileMetadataService;
use OCA\PhotoFrames\Source\SourceFile;
use OCP\FilesMetadata\IFilesMetadataManager;
use OCP\FilesMetadata\Model\IFilesMetadata;
use OCP\IDBConnection;
use PHPUnit\Framework\TestCase;

class FileMetadataServiceTest extends TestCase
{
  /**
   * A service without Memories installed, backed by the given Nextcloud metadata.
   *
   * @param array<int, array<string, int|string>> $metadataByFileId
   */
  private function serviceWithoutMemories(array $metadataByFileId): FileMetadataService
  {
    $connection = $this->createMock(IDBConnection::class);
    $connection->method('tableExists')->willReturn(false);

    $metadataManager = $this->createMock(IFilesMetadataManager::class);
    $metadataManager->method('getMetadataForFiles')->willReturnCallback(
      fn (array $fileIds) => array_map(
        fn (array $values) => $this->metadata($values),
        array_intersect_key($metadataByFileId, array_flip($fileIds)),
      ),
    );

    return new FileMetadataService($connection, $metadataManager);
  }

  /**
   * @param array<string, int|string> $values
   */
  private function metadata(array $values): IFilesMetadata
  {
    $metadata = $this->createMock(IFilesMetadata::class);
    $metadata->method('hasKey')->willReturnCallback(fn (string $key) => array_key_exists($key, $values));
    $metadata->method('getInt')->willReturnCallback(fn (string $key) => (int) $values[$key]);
    $metadata->method('getString')->willReturnCallback(fn (string $key) => (string) $values[$key]);
    return $metadata;
  }

  public function testEnrichSetsCapturedDateAndPlaceFromNextcloudMetadata(): void
  {
    $file = new SourceFile(1, 7, 'bob', 'image/jpeg', 10, 20);

    $this->serviceWithoutMemories([
      7 => ['photos-original_date_time' => 1700000000, 'photos-place' => 'Copenhagen'],
    ])->enrich([$file]);

    $this->assertSame(1700000000, $file->getCapturedAtTimestamp());
    $this->assertSame('Copenhagen', $file->getPlace());
  }

  public function testEnrichKeepsMtimeAndClearsPlaceWithoutMetadata(): void
  {
    $file = new SourceFile(1, 7, 'bob', 'image/jpeg', 10, 20, 'Stale place');

    $this->serviceWithoutMemories([])->enrich([$file]);

    $this->assertSame(20, $file->getCapturedAtTimestamp());
    $this->assertNull($file->getPlace());
  }
}

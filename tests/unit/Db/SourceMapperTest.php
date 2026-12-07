<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Tests\Db;

use OCA\PhotoFrames\Db\EntryMapper;
use OCA\PhotoFrames\Db\Source;
use OCA\PhotoFrames\Db\SourceMapper;
use OCP\IDBConnection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class SourceMapperTest extends TestCase
{
  private function existing(int $id, int $albumId, int $position = 0): Source
  {
    $source = new Source();
    $source->setId($id);
    $source->setAlbumId($albumId);
    $source->setPosition($position);
    return $source;
  }

  private function postedExisting(int $id, int $position): Source
  {
    $source = new Source();
    $source->setId($id);
    $source->setPosition($position);
    return $source;
  }

  private function postedNew(int $albumId, int $position): Source
  {
    $source = new Source();
    $source->setAlbumId($albumId);
    $source->setPosition($position);
    return $source;
  }

  public function testPlanSyncKeepsReferencedRowsAndRenumbersPositions()
  {
    $one = $this->existing(1, 10, 0);
    $two = $this->existing(2, 20, 1);

    $plan = SourceMapper::planSync([$one, $two], [$this->postedExisting(2, 0), $this->postedExisting(1, 1)]);

    $this->assertCount(2, $plan['update']);
    $this->assertSame($two, $plan['update'][0]);
    $this->assertSame(0, $plan['update'][0]->getPosition());
    $this->assertSame(20, $plan['update'][0]->getAlbumId());
    $this->assertSame($one, $plan['update'][1]);
    $this->assertSame(1, $plan['update'][1]->getPosition());
    $this->assertSame(10, $plan['update'][1]->getAlbumId());
    $this->assertSame([], $plan['insert']);
    $this->assertSame([], $plan['delete']);
  }

  public function testPlanSyncInsertsSourcesWithoutId()
  {
    $new = $this->postedNew(30, 1);

    $plan = SourceMapper::planSync([$this->existing(1, 10)], [$this->postedExisting(1, 0), $new]);

    $this->assertCount(1, $plan['insert']);
    $this->assertSame($new, $plan['insert'][0]);
    $this->assertSame(30, $plan['insert'][0]->getAlbumId());
    $this->assertSame(1, $plan['insert'][0]->getPosition());
  }

  public function testPlanSyncDeletesUnreferencedRows()
  {
    $plan = SourceMapper::planSync(
      [$this->existing(1, 10), $this->existing(2, 20)],
      [$this->postedExisting(2, 0)]
    );

    $this->assertCount(1, $plan['delete']);
    $this->assertSame(1, $plan['delete'][0]->getId());
  }

  public function testPlanSyncDropsForeignIds()
  {
    $plan = SourceMapper::planSync(
      [$this->existing(1, 10)],
      [$this->postedExisting(1, 0), $this->postedExisting(99, 1)]
    );

    $this->assertCount(1, $plan['update']);
    $this->assertSame(1, $plan['update'][0]->getId());
    $this->assertSame([], $plan['insert']);
  }

  public function testAssertPlanKeepsSourceRejectsEmptyResult()
  {
    $plan = SourceMapper::planSync([$this->existing(1, 10)], [$this->postedExisting(99, 0)]);

    $this->expectException(\InvalidArgumentException::class);
    SourceMapper::assertPlanKeepsSource($plan);
  }

  public function testAssertPlanKeepsSourceAcceptsInsertOrUpdate()
  {
    SourceMapper::assertPlanKeepsSource(SourceMapper::planSync([], [$this->postedNew(5, 0)]));
    SourceMapper::assertPlanKeepsSource(SourceMapper::planSync([$this->existing(1, 10)], [$this->postedExisting(1, 0)]));
    $this->addToAssertionCount(1);
  }

  public function testPlanSyncKeepsAPostedDuplicateOnce()
  {
    $one = $this->existing(1, 10, 0);

    $plan = SourceMapper::planSync([$one], [$this->postedExisting(1, 0), $this->postedExisting(1, 1)]);

    $this->assertSame([$one], $plan['update']);
    $this->assertSame(0, $one->getPosition());
    $this->assertSame([], $plan['insert']);
    $this->assertSame([], $plan['delete']);
  }

  /**
   * A mapper for frame 4 storing $stored, whose writes go to $log instead of the database.
   *
   * @param Source[] $stored
   * @param string[] $log
   */
  private function mapperLogging(array $stored, IDBConnection $db, EntryMapper $entryMapper, array &$log): SourceMapper&MockObject
  {
    $mapper = $this->getMockBuilder(SourceMapper::class)
      ->setConstructorArgs([$db, $entryMapper])
      ->onlyMethods(['findByFrameId', 'update', 'insert', 'delete'])
      ->getMock();
    $mapper->method('findByFrameId')->with(4)->willReturn($stored);
    $mapper->method('update')->willReturnCallback(function (Source $source) use (&$log) {
      $log[] = "update {$source->getId()} at {$source->getPosition()}";
      return $source;
    });
    $mapper->method('insert')->willReturnCallback(function (Source $source) use (&$log) {
      $log[] = "insert album {$source->getAlbumId()} at {$source->getPosition()} for frame {$source->getFrameId()}";
      return $source;
    });
    $mapper->method('delete')->willReturnCallback(function (Source $source) use (&$log) {
      $log[] = "delete {$source->getId()}";
      return $source;
    });
    return $mapper;
  }

  public function testUpsertFrameSourcesAppliesPlanInOneTransaction()
  {
    $log = [];
    $db = $this->createMock(IDBConnection::class);
    $db->method('beginTransaction')->willReturnCallback(function () use (&$log) { $log[] = 'begin'; });
    $db->method('commit')->willReturnCallback(function () use (&$log) { $log[] = 'commit'; });
    $db->expects($this->never())->method('rollBack');
    $entryMapper = $this->createMock(EntryMapper::class);
    $entryMapper->method('deleteFrameEntries')->willReturnCallback(function (int $frameId, ?array $sourceIds) use (&$log) {
      $log[] = "delete entries of frame {$frameId} sources " . implode(',', $sourceIds);
      return 0;
    });
    $mapper = $this->mapperLogging([$this->existing(1, 10, 0), $this->existing(2, 20, 1)], $db, $entryMapper, $log);

    $mapper->upsertFrameSources(4, [$this->postedNew(30, 0), $this->postedExisting(1, 1)]);

    $this->assertSame([
      'begin',
      'update 1 at 1',
      'insert album 30 at 0 for frame 4',
      // The source's entries go first, so none are left pointing at a deleted source
      'delete entries of frame 4 sources 2',
      'delete 2',
      'commit',
    ], $log);
  }

  public function testUpsertFrameSourcesRollsBackAndRethrows()
  {
    $log = [];
    $db = $this->createMock(IDBConnection::class);
    $db->expects($this->once())->method('beginTransaction');
    $db->expects($this->never())->method('commit');
    $db->expects($this->once())->method('rollBack');
    $entryMapper = $this->createMock(EntryMapper::class);
    $entryMapper->method('deleteFrameEntries')->willThrowException(new \RuntimeException('boom'));
    $mapper = $this->mapperLogging([$this->existing(1, 10, 0), $this->existing(2, 20, 1)], $db, $entryMapper, $log);

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('boom');

    $mapper->upsertFrameSources(4, [$this->postedExisting(1, 0)]);
  }

  public function testUpsertFrameSourcesRejectsRemovingEverySourceBeforeWriting()
  {
    $log = [];
    $db = $this->createMock(IDBConnection::class);
    $db->expects($this->never())->method('beginTransaction');
    $mapper = $this->mapperLogging([$this->existing(1, 10, 0)], $db, $this->createMock(EntryMapper::class), $log);

    try {
      $mapper->upsertFrameSources(4, [$this->postedExisting(99, 0)]);
      $this->fail('Expected the sync to be rejected');
    } catch (\InvalidArgumentException) {
      $this->assertSame([], $log);
    }
  }
}

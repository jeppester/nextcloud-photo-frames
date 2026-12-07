<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Tests\Db;

use OCA\PhotoFrames\Db\EntryMapper;
use OCP\IDBConnection;
use PHPUnit\Framework\TestCase;

class EntryMapperTest extends TestCase
{
  private function connectionLockingFrame(int $frameId): IDBConnection
  {
    $db = $this->createMock(IDBConnection::class);
    $db->expects($this->once())->method('beginTransaction');
    $db->expects($this->once())->method('executeStatement')
      ->with($this->stringContains('photo_frames_frames'), [$frameId])
      ->willReturn(1);
    return $db;
  }

  public function testWithFrameLockCommitsAndReturnsCallbackResult()
  {
    $db = $this->connectionLockingFrame(7);
    $db->expects($this->once())->method('commit');
    $db->expects($this->never())->method('rollBack');

    $result = (new EntryMapper($db))->withFrameLock(7, fn () => 'picked');

    $this->assertSame('picked', $result);
  }

  public function testWithFrameLockRollsBackAndRethrows()
  {
    $db = $this->connectionLockingFrame(7);
    $db->expects($this->never())->method('commit');
    $db->expects($this->once())->method('rollBack');

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('boom');

    (new EntryMapper($db))->withFrameLock(7, function () {
      throw new \RuntimeException('boom');
    });
  }

  public function testDeleteFrameEntriesWithNoSourceIdsDeletesNothing()
  {
    $db = $this->createMock(IDBConnection::class);
    // An empty list must not fall through to deleting every entry of the frame
    $db->expects($this->never())->method('getQueryBuilder');

    $this->assertSame(0, (new EntryMapper($db))->deleteFrameEntries(7, []));
  }
}

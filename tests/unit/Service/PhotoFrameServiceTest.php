<?php

declare(strict_types=1);

namespace Service;

use OCA\PhotoFrames\Db\Entry;
use OCA\PhotoFrames\Db\EntryMapper;
use OCA\PhotoFrames\Db\Frame;
use OCA\PhotoFrames\Db\FrameFile;
use OCA\PhotoFrames\Db\FrameMapper;
use OCA\PhotoFrames\Service\PhotoFrameService;
use OCP\Files\File;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use OCP\Files\IUserFolder;
use OCP\Files\NotPermittedException;
use PHPUnit\Framework\TestCase;

class PhotoFrameServiceTest extends TestCase
{
  public function testGetEntryExpiry1PerHour()
  {
    $entryMapper = $this->createMock(EntryMapper::class);
    $frameMapper = $this->createMock(FrameMapper::class);
    $rootFolder = $this->createMock(IRootFolder::class);

    $frame = new Frame();
    $frame->setRotationUnit(FrameMapper::ROTATION_UNIT_HOUR);
    $frame->setRotationsPerUnit(1);
    $frame->setStartDayAt('06:30');
    $frame->setEndDayAt('20:00');
    $frame->setTimezone(new \DateTimeZone('UTC'));

    $service = new PhotoFrameService($entryMapper, $frameMapper, $rootFolder, $frame);

    $entry = new Entry();

    $testTimes = [
      ['01:02', '07:30'],
      ['12:45', '13:30'],
      ['19:31', '24:00'],
    ];

    foreach ($testTimes as $testTime) {
      $entry->setCreatedAt((new \DateTime)->modify($testTime[0]));
      $this->assertEquals((new \DateTime)->modify($testTime[1]), $service->getEntryExpiry($entry));
    }
  }

  public function testGetEntryExpiry2PerHour()
  {
    $entryMapper = $this->createMock(EntryMapper::class);
    $frameMapper = $this->createMock(FrameMapper::class);
    $rootFolder = $this->createMock(IRootFolder::class);

    $frame = new Frame();
    $frame->setRotationUnit(FrameMapper::ROTATION_UNIT_HOUR);
    $frame->setRotationsPerUnit(2);
    $frame->setStartDayAt('06:30');
    $frame->setEndDayAt('20:00');
    $frame->setTimezone(new \DateTimeZone('UTC'));

    $service = new PhotoFrameService($entryMapper, $frameMapper, $rootFolder, $frame);

    $entry = new Entry();

    $testTimes = [
      ['01:02', '07:00'],
      ['07:02', '07:30'],
      ['12:45', '13:00'],
      ['19:31', '24:00'],
    ];

    foreach ($testTimes as $testTime) {
      $entry->setCreatedAt((new \DateTime)->modify($testTime[0]));
      $this->assertEquals((new \DateTime)->modify($testTime[1]), $service->getEntryExpiry($entry));
    }
  }

  public function testGetEntryExpiry6PerHour()
  {
    $entryMapper = $this->createMock(EntryMapper::class);
    $frameMapper = $this->createMock(FrameMapper::class);
    $rootFolder = $this->createMock(IRootFolder::class);

    $frame = new Frame();
    $frame->setRotationUnit(FrameMapper::ROTATION_UNIT_HOUR);
    $frame->setRotationsPerUnit(6);
    $frame->setStartDayAt('06:55');
    $frame->setEndDayAt('20:00');
    $frame->setTimezone(new \DateTimeZone('UTC'));

    $service = new PhotoFrameService($entryMapper, $frameMapper, $rootFolder, $frame);

    $entry = new Entry();

    $testTimes = [
      ['06:50', '07:05'],
      ['07:09', '07:15'],
      ['12:45', '12:55'],
      ['19:54', '19:55'],
      ['19:55', '24:00'],
    ];

    foreach ($testTimes as $testTime) {
      $entry->setCreatedAt((new \DateTime)->modify($testTime[0]));
      $this->assertEquals((new \DateTime)->modify($testTime[1]), $service->getEntryExpiry($entry));
    }
  }

  public function testGetEntryExpiry1PerDay()
  {
    $entryMapper = $this->createMock(EntryMapper::class);
    $frameMapper = $this->createMock(FrameMapper::class);
    $rootFolder = $this->createMock(IRootFolder::class);

    $frame = new Frame();
    $frame->setRotationUnit(FrameMapper::ROTATION_UNIT_DAY);
    $frame->setRotationsPerUnit(1);
    $frame->setStartDayAt('06:30');
    $frame->setEndDayAt('20:00');
    $frame->setTimezone(new \DateTimeZone('UTC'));

    $service = new PhotoFrameService($entryMapper, $frameMapper, $rootFolder, $frame);

    $entry = new Entry();

    $testTimes = [
      ['01:02', '24:00'],
      ['12:45', '24:00'],
      ['19:31', '24:00'],
    ];

    foreach ($testTimes as $testTime) {
      $entry->setCreatedAt((new \DateTime)->modify($testTime[0]));
      $this->assertEquals((new \DateTime)->modify($testTime[1]), $service->getEntryExpiry($entry));
    }
  }

  public function testGetEntryExpiry2PerDay()
  {
    $entryMapper = $this->createMock(EntryMapper::class);
    $frameMapper = $this->createMock(FrameMapper::class);
    $rootFolder = $this->createMock(IRootFolder::class);

    $frame = new Frame();
    $frame->setRotationUnit(FrameMapper::ROTATION_UNIT_DAY);
    $frame->setRotationsPerUnit(2);
    $frame->setStartDayAt('06:00');
    $frame->setEndDayAt('20:00');
    $frame->setTimezone(new \DateTimeZone('UTC'));

    $service = new PhotoFrameService($entryMapper, $frameMapper, $rootFolder, $frame);

    $entry = new Entry();

    $testTimes = [
      ['02:02', '13:00'],
      ['12:59', '13:00'],
      ['13:01', '24:00'],
      ['19:31', '24:00'],
    ];

    foreach ($testTimes as $testTime) {
      $entry->setCreatedAt((new \DateTime)->modify($testTime[0]));
      $this->assertEquals((new \DateTime)->modify($testTime[1]), $service->getEntryExpiry($entry));
    }
  }

  public function testGetEntryExpiry3PerDay()
  {
    $entryMapper = $this->createMock(EntryMapper::class);
    $frameMapper = $this->createMock(FrameMapper::class);
    $rootFolder = $this->createMock(IRootFolder::class);

    $frame = new Frame();
    $frame->setRotationUnit(FrameMapper::ROTATION_UNIT_DAY);
    $frame->setRotationsPerUnit(3);
    $frame->setStartDayAt('07:00');
    $frame->setEndDayAt('22:00');
    $frame->setTimezone(new \DateTimeZone('UTC'));

    $service = new PhotoFrameService($entryMapper, $frameMapper, $rootFolder, $frame);

    $entry = new Entry();

    $testTimes = [
      ['02:02', '12:00'],
      ['11:59', '12:00'],
      ['12:01', '17:00'],
      ['16:59', '17:00'],
      ['17:01', '24:00'],
      ['22:01', '24:00'],
    ];

    foreach ($testTimes as $testTime) {
      $entry->setCreatedAt((new \DateTime)->modify($testTime[0]));
      $this->assertEquals((new \DateTime)->modify($testTime[1]), $service->getEntryExpiry($entry));
    }
  }

  public function testGetEntryExpiry4PerDay()
  {
    $entryMapper = $this->createMock(EntryMapper::class);
    $frameMapper = $this->createMock(FrameMapper::class);
    $rootFolder = $this->createMock(IRootFolder::class);

    $frame = new Frame();
    $frame->setRotationUnit(FrameMapper::ROTATION_UNIT_DAY);
    $frame->setRotationsPerUnit(4);
    $frame->setStartDayAt('00:00');
    $frame->setEndDayAt('24:00');
    $frame->setTimezone(new \DateTimeZone('UTC'));

    $service = new PhotoFrameService($entryMapper, $frameMapper, $rootFolder, $frame);

    $entry = new Entry();

    $testTimes = [
      ['02:02', '06:00'],
      ['05:59', '06:00'],
      ['06:01', '12:00'],
      ['11:59', '12:00'],
      ['12:01', '18:00'],
      ['17:59', '18:00'],
      ['18:01', '24:00'],
      ['23:59', '24:00'],
    ];

    foreach ($testTimes as $testTime) {
      $entry->setCreatedAt((new \DateTime)->modify($testTime[0]));
      $this->assertEquals((new \DateTime)->modify($testTime[1]), $service->getEntryExpiry($entry));
    }
  }

  public function testGetEntryExpiry3PerMinute()
  {
    $entryMapper = $this->createMock(EntryMapper::class);
    $frameMapper = $this->createMock(FrameMapper::class);
    $rootFolder = $this->createMock(IRootFolder::class);

    $frame = new Frame();
    $frame->setRotationUnit(FrameMapper::ROTATION_UNIT_MINUTE);
    $frame->setRotationsPerUnit(3);
    $frame->setStartDayAt('06:31');
    $frame->setEndDayAt('08:00');
    $frame->setTimezone(new \DateTimeZone('UTC'));

    $service = new PhotoFrameService($entryMapper, $frameMapper, $rootFolder, $frame);

    $entry = new Entry();

    $testTimes = [
      ['01:02:00', '06:31:20'],
      ['06:31:20', '06:31:40'],
      ['07:59:45', '24:00'],
    ];

    foreach ($testTimes as $testTime) {
      $entry->setCreatedAt((new \DateTime)->modify($testTime[0]));
      $this->assertEquals((new \DateTime)->modify($testTime[1]), $service->getEntryExpiry($entry));
    }
  }

  public function testMidnightEndDayAt()
  {
    $entryMapper = $this->createMock(EntryMapper::class);
    $frameMapper = $this->createMock(FrameMapper::class);
    $rootFolder = $this->createMock(IRootFolder::class);

    $frame = new Frame();
    $frame->setRotationUnit(FrameMapper::ROTATION_UNIT_DAY);
    $frame->setRotationsPerUnit(2);
    $frame->setStartDayAt('00:00');
    $frame->setEndDayAt('00:00');
    $frame->setTimezone(new \DateTimeZone('UTC'));

    $service = new PhotoFrameService($entryMapper, $frameMapper, $rootFolder, $frame);

    $entry = new Entry();

    $testTimes = [
      ['00:00:20', '12:00'],
      ['15:00:23', '24:00'],
    ];

    foreach ($testTimes as $testTime) {
      $entry->setCreatedAt((new \DateTime)->modify($testTime[0]));
      $this->assertEquals((new \DateTime)->modify($testTime[1]), $service->getEntryExpiry($entry));
    }
  }

  public function testSortFrameFilesBySelectionMethodLatest()
  {
    $entryMapper = $this->createMock(EntryMapper::class);
    $frameMapper = $this->createMock(FrameMapper::class);
    $rootFolder = $this->createMock(IRootFolder::class);

    $frame = new Frame();
    $frame->setSelectionMethod(FrameMapper::SELECTION_METHOD_LATEST);

    $service = new PhotoFrameService($entryMapper, $frameMapper, $rootFolder, $frame);

    $frameFiles = [
      new FrameFile(1, "admin", 'image/jpg', 1600025000, 1700025000, null),
      new FrameFile(1, "admin", 'image/jpg', 1600020000, 1700025000, null),
      new FrameFile(1, "admin", 'image/jpg', 1600015000, 1700025000, null),
      new FrameFile(1, "admin", 'image/jpg', 1600020000, 1700020000, null),
      new FrameFile(1, "admin", 'image/jpg', 1600015000, 1700020000, null),
      new FrameFile(1, "admin", 'image/jpg', 1600025000, 1700015000, null),
    ];

    $randomized = $frameFiles;
    shuffle($randomized);
    $this->assertEquals($frameFiles, $service->sortFrameFilesBySelectionMethod($randomized));
  }

  public function testSortFrameFilesBySelectionMethodOldest()
  {
    $entryMapper = $this->createMock(EntryMapper::class);
    $frameMapper = $this->createMock(FrameMapper::class);
    $rootFolder = $this->createMock(IRootFolder::class);

    $frame = new Frame();
    $frame->setSelectionMethod(FrameMapper::SELECTION_METHOD_OLDEST);

    $service = new PhotoFrameService($entryMapper, $frameMapper, $rootFolder, $frame);

    $frameFiles = [
      new FrameFile(1, "admin", 'image/jpg', 1600025000, 1700015000, null),
      new FrameFile(1, "admin", 'image/jpg', 1600015000, 1700020000, null),
      new FrameFile(1, "admin", 'image/jpg', 1600020000, 1700020000, null),
      new FrameFile(1, "admin", 'image/jpg', 1600015000, 1700025000, null),
      new FrameFile(1, "admin", 'image/jpg', 1600020000, 1700025000, null),
      new FrameFile(1, "admin", 'image/jpg', 1600025000, 1700025000, null),
    ];

    $randomized = $frameFiles;
    shuffle($randomized);
    $this->assertEquals($frameFiles, $service->sortFrameFilesBySelectionMethod($randomized));
  }

  public function testFavorNewAdditions()
  {
    $entryMapper = $this->createMock(EntryMapper::class);
    $frameMapper = $this->createMock(FrameMapper::class);
    $rootFolder = $this->createMock(IRootFolder::class);

    $frame = new Frame();
    $frame->setSelectionMethod(FrameMapper::SELECTION_METHOD_OLDEST);
    $frame->setFavorNewAdditions(true);

    $service = new PhotoFrameService($entryMapper, $frameMapper, $rootFolder, $frame);

    $oneWeekAgo = (new \DateTime())->modify('-1 week')->getTimestamp();
    $oneDaySeconds = 3600 * 24;

    $notNewlyAdded = [
      new FrameFile(1, "admin", 'image/jpg', $oneWeekAgo - 5 * $oneDaySeconds, 1600015000, null),
      new FrameFile(1, "admin", 'image/jpg', $oneWeekAgo - 4 * $oneDaySeconds, 1600020000, null),
      new FrameFile(1, "admin", 'image/jpg', $oneWeekAgo - 2 * $oneDaySeconds, 1600015000, null),
      new FrameFile(1, "admin", 'image/jpg', $oneWeekAgo - 5 * $oneDaySeconds, 1600025000, null),
      new FrameFile(1, "admin", 'image/jpg', $oneWeekAgo - 3 * $oneDaySeconds, 1600020000, null),
    ];

    $newlyAdded = [
      new FrameFile(1, "admin", 'image/jpg', $oneWeekAgo + 2 * $oneDaySeconds, 1600025000, null),
      new FrameFile(1, "admin", 'image/jpg', $oneWeekAgo + 1 * $oneDaySeconds, 1600025000, null),
    ];

    $toSort = [
      $notNewlyAdded[0],
      $notNewlyAdded[1],
      $newlyAdded[1],
      $notNewlyAdded[2],
      $notNewlyAdded[3],
      $notNewlyAdded[4],
      $newlyAdded[0],
    ];

    $expectedResult = [
      $newlyAdded[1],
      $newlyAdded[0],
      $notNewlyAdded[0],
      $notNewlyAdded[1],
      $notNewlyAdded[2],
      $notNewlyAdded[3],
      $notNewlyAdded[4],
    ];

    $this->assertEquals($expectedResult, $service->favorNewAdditions($toSort));
  }

  private function makeAlbumFrame(): Frame
  {
    $frame = new Frame();
    $frame->setId(7);
    $frame->setUserUid('alice');
    $frame->setAlbumId(42);
    $frame->setRotationUnit(FrameMapper::ROTATION_UNIT_HOUR);
    $frame->setRotationsPerUnit(1);
    $frame->setStartDayAt('00:00');
    $frame->setEndDayAt('00:00');
    $frame->setSelectionMethod(FrameMapper::SELECTION_METHOD_LATEST);
    $frame->setFavorNewAdditions(false);
    $frame->setTimezone(new \DateTimeZone('UTC'));
    return $frame;
  }

  public function testGetCurrentFrameFileReturnsNullWhenOwnerLostAlbumAccess()
  {
    $entryMapper = $this->createMock(EntryMapper::class);
    $frameMapper = $this->createMock(FrameMapper::class);
    $rootFolder = $this->createMock(IRootFolder::class);
    $frame = $this->makeAlbumFrame();

    $entry = new Entry();
    $entry->setFileId(1);
    $entry->setFrameId(7);
    $entry->setCreatedAt(new \DateTime());

    // Share revoked: the album is no longer among alice's available albums
    $frameMapper->method('validAlbumForUser')->with('alice', 42)->willReturn(null);
    $entryMapper->method('getLatestEntry')->willReturn($entry);
    $frameMapper->method('getFrameFileById')->willReturn(new FrameFile(1, 'bob', 'image/jpeg', 0, 0, null));
    $frameMapper->method('getFrameFiles')->willReturn([new FrameFile(2, 'bob', 'image/jpeg', 0, 0, null)]);
    $entryMapper->expects($this->never())->method('createEntry');

    $service = new PhotoFrameService($entryMapper, $frameMapper, $rootFolder, $frame);

    $this->assertNull($service->getCurrentFrameFile());
  }

  public function testGetCurrentFrameFileServesPhotoWhenOwnerHasAlbumAccess()
  {
    $entryMapper = $this->createMock(EntryMapper::class);
    $frameMapper = $this->createMock(FrameMapper::class);
    $rootFolder = $this->createMock(IRootFolder::class);
    $frame = $this->makeAlbumFrame();

    $entry = new Entry();
    $entry->setFileId(1);
    $entry->setFrameId(7);
    $entry->setCreatedAt(new \DateTime());

    $frameMapper->method('validAlbumForUser')->with('alice', 42)->willReturn(42);
    $entryMapper->method('getLatestEntry')->willReturn($entry);
    $frameMapper->method('getFrameFileById')->willReturn(new FrameFile(1, 'bob', 'image/jpeg', 0, 0, null));

    $service = new PhotoFrameService($entryMapper, $frameMapper, $this->rootFolderWithFiles([1]), $frame);

    $frameFile = $service->getCurrentFrameFile();
    $this->assertSame(1, $frameFile?->getFileId());
    $this->assertInstanceOf(File::class, $frameFile?->getNode());
  }

  private function createUserFolderMock()
  {
    // getUserFolder() returns IUserFolder on newer Nextcloud versions
    return $this->createMock(interface_exists(IUserFolder::class) ? IUserFolder::class : Folder::class);
  }

  private function rootFolderWithFiles(array $reachableFileIds): IRootFolder
  {
    $userFolder = $this->createUserFolderMock();
    $userFolder->method('getById')->willReturnCallback(
      fn (int $fileId) => in_array($fileId, $reachableFileIds, true) ? [$this->createMock(File::class)] : []
    );

    $rootFolder = $this->createMock(IRootFolder::class);
    $rootFolder->method('getUserFolder')->willReturn($userFolder);
    return $rootFolder;
  }

  private function entryMapperCreatingEntries(): EntryMapper
  {
    $entryMapper = $this->createMock(EntryMapper::class);
    $entryMapper->method('createEntry')->willReturnCallback(function (int $fileId, int $frameId) {
      $entry = new Entry();
      $entry->setFileId($fileId);
      $entry->setFrameId($frameId);
      $entry->setCreatedAt(new \DateTime());
      return $entry;
    });
    return $entryMapper;
  }

  public function testGetCurrentFrameFileMovesOnWhenCurrentFileIsUnreachable()
  {
    $entryMapper = $this->entryMapperCreatingEntries();
    $frameMapper = $this->createMock(FrameMapper::class);

    $entry = new Entry();
    $entry->setFileId(1);
    $entry->setFrameId(7);
    $entry->setCreatedAt(new \DateTime());

    $frameMapper->method('validAlbumForUser')->willReturn(42);
    $entryMapper->method('getLatestEntry')->willReturn($entry);
    $entryMapper->method('getUsedFileIds')->willReturn([1]);
    $frameMapper->method('getFrameFileById')->willReturn(new FrameFile(1, 'bob', 'image/jpeg', 0, 0, null));
    $frameMapper->method('getFrameFiles')->willReturn([
      new FrameFile(1, 'bob', 'image/jpeg', 0, 0, null),
      new FrameFile(2, 'bob', 'image/jpeg', 0, 0, null),
    ]);
    $entryMapper->expects($this->once())->method('createEntry')->with(2, 7);

    $service = new PhotoFrameService($entryMapper, $frameMapper, $this->rootFolderWithFiles([2]), $this->makeAlbumFrame());

    $this->assertSame(2, $service->getCurrentFrameFile()?->getFileId());
  }

  public function testGetCurrentFrameFileSkipsUnreachableCandidates()
  {
    $entryMapper = $this->entryMapperCreatingEntries();
    $frameMapper = $this->createMock(FrameMapper::class);

    $frameMapper->method('validAlbumForUser')->willReturn(42);
    $entryMapper->method('getLatestEntry')->willReturn(null);
    $entryMapper->method('getUsedFileIds')->willReturn([]);
    // Selection method "latest" would pick file 1 first
    $frameMapper->method('getFrameFiles')->willReturn([
      new FrameFile(1, 'bob', 'image/jpeg', 0, 200, null),
      new FrameFile(2, 'bob', 'image/jpeg', 0, 100, null),
    ]);
    $entryMapper->expects($this->never())->method('deleteFrameEntries');
    $entryMapper->expects($this->once())->method('createEntry')->with(2, 7);

    $service = new PhotoFrameService($entryMapper, $frameMapper, $this->rootFolderWithFiles([2]), $this->makeAlbumFrame());

    $this->assertSame(2, $service->getCurrentFrameFile()?->getFileId());
  }

  public function testGetCurrentFrameFileStartsNewCycleWhenOnlyUnreachableFilesAreUnused()
  {
    $entryMapper = $this->entryMapperCreatingEntries();
    $frameMapper = $this->createMock(FrameMapper::class);

    $frameMapper->method('validAlbumForUser')->willReturn(42);
    $entryMapper->method('getLatestEntry')->willReturn(null);
    // Deleting the entries empties the used file ids
    $entryMapper->method('getUsedFileIds')->willReturnOnConsecutiveCalls([2], []);
    $frameMapper->method('getFrameFiles')->willReturn([
      new FrameFile(1, 'bob', 'image/jpeg', 0, 200, null),
      new FrameFile(2, 'bob', 'image/jpeg', 0, 100, null),
    ]);
    $entryMapper->expects($this->once())->method('deleteFrameEntries')->with(7);
    $entryMapper->expects($this->once())->method('createEntry')->with(2, 7);

    $service = new PhotoFrameService($entryMapper, $frameMapper, $this->rootFolderWithFiles([2]), $this->makeAlbumFrame());

    $this->assertSame(2, $service->getCurrentFrameFile()?->getFileId());
  }

  public function testGetCurrentFrameFileReturnsNullWhenNoFileIsReachable()
  {
    $entryMapper = $this->entryMapperCreatingEntries();
    $frameMapper = $this->createMock(FrameMapper::class);

    $frameMapper->method('validAlbumForUser')->willReturn(42);
    $entryMapper->method('getLatestEntry')->willReturn(null);
    $entryMapper->method('getUsedFileIds')->willReturnOnConsecutiveCalls([1], []);
    $frameMapper->method('getFrameFiles')->willReturn([
      new FrameFile(1, 'bob', 'image/jpeg', 0, 0, null),
      new FrameFile(2, 'bob', 'image/jpeg', 0, 0, null),
    ]);
    // A new cycle is attempted once, then it gives up
    $entryMapper->expects($this->once())->method('deleteFrameEntries')->with(7);
    $entryMapper->expects($this->never())->method('createEntry');

    $service = new PhotoFrameService($entryMapper, $frameMapper, $this->rootFolderWithFiles([]), $this->makeAlbumFrame());

    $this->assertNull($service->getCurrentFrameFile());
  }

  public function testGetCurrentFrameFileSkipsFilesWhoseOwnerCannotBeResolved()
  {
    $entryMapper = $this->entryMapperCreatingEntries();
    $frameMapper = $this->createMock(FrameMapper::class);

    $frameMapper->method('validAlbumForUser')->willReturn(42);
    $entryMapper->method('getLatestEntry')->willReturn(null);
    $entryMapper->method('getUsedFileIds')->willReturn([]);
    $frameMapper->method('getFrameFiles')->willReturn([
      new FrameFile(1, 'deleted-user', 'image/jpeg', 0, 200, null),
      new FrameFile(2, 'bob', 'image/jpeg', 0, 100, null),
    ]);
    $entryMapper->expects($this->once())->method('createEntry')->with(2, 7);

    $userFolder = $this->createUserFolderMock();
    $userFolder->method('getById')->willReturn([$this->createMock(File::class)]);
    $rootFolder = $this->createMock(IRootFolder::class);
    $rootFolder->method('getUserFolder')->willReturnCallback(function (string $userUid) use ($userFolder) {
      if ($userUid === 'deleted-user') {
        throw new NotPermittedException('User does not exist');
      }
      return $userFolder;
    });

    $service = new PhotoFrameService($entryMapper, $frameMapper, $rootFolder, $this->makeAlbumFrame());

    $this->assertSame(2, $service->getCurrentFrameFile()?->getFileId());
  }
}

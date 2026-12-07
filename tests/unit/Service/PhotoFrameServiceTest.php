<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Tests\Service;

use OCA\PhotoFrames\Db\Entry;
use OCA\PhotoFrames\Db\Frame;
use OCA\PhotoFrames\Db\RotationUnit;
use OCA\PhotoFrames\Db\SelectionMethod;
use OCA\PhotoFrames\Db\SourceMixing;
use OCA\PhotoFrames\Service\FileMetadataService;
use OCA\PhotoFrames\Service\PhotoFrameService;
use OCA\PhotoFrames\Source\FrameSource;
use OCA\PhotoFrames\Source\SourceFile;
use OCA\PhotoFrames\Tests\Fakes\FakeSource;
use OCA\PhotoFrames\Tests\Fakes\InMemoryEntryMapper;
use OCP\Files\File;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use OCP\Files\IUserFolder;
use OCP\Files\NotPermittedException;
use OCP\IPreview;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Picking the frame's current photo. The frame is 7, sorted "latest" first; see jpeg() for the file fixtures.
 */
class PhotoFrameServiceTest extends TestCase
{
  public static function allMixingModes(): array
  {
    return array_combine(
      array_map(fn (SourceMixing $mode) => $mode->value, SourceMixing::cases()),
      array_map(fn (SourceMixing $mode) => [$mode], SourceMixing::cases()),
    );
  }

  public static function turnTakingMixingModes(): array
  {
    return [
      'alternate' => [SourceMixing::Alternate],
      'sequential' => [SourceMixing::Sequential],
    ];
  }

  // The current photo

  public function testCurrentPhotoIsReservedFromItsSource(): void
  {
    $entries = new InMemoryEntryMapper();
    $service = $this->service($entries, [1, 2], [new FakeSource(1, [$this->jpeg(1), $this->jpeg(2)])]);

    $first = $service->getCurrentFrameFile();
    $second = $service->getCurrentFrameFile();

    $this->assertSame(1, $first?->getFileId());
    $this->assertSame(1, $second?->getFileId());
    $this->assertCount(1, $entries->all());
    $this->assertInstanceOf(File::class, $second?->getNode());
    $this->assertSame(1, $entries->lockCount); // the second call didn't need to switch
  }

  public function testWaiterReturnsPhotoPickedWhileWaitingForLock(): void
  {
    $entries = new InMemoryEntryMapper();
    $service = $this->service($entries, [1, 2, 3], [new FakeSource(1, [$this->jpeg(1), $this->jpeg(2), $this->jpeg(3)])]);
    $this->assertSame(1, $service->getCurrentFrameFile()?->getFileId());
    $entries->expireAll();

    // Another request switches the photo while this one waits; it takes file 3, which this one would not pick (2)
    $entries->onLock(fn () => $entries->createEntry(3, 7, 1));

    $this->assertSame(3, $service->getCurrentFrameFile()?->getFileId());
    $this->assertCount(2, $entries->all());
  }

  public function testPicksNewPhotoWhenLatestEntrySourceIsGone(): void
  {
    $entries = new InMemoryEntryMapper();
    $a = new FakeSource(1, [$this->jpeg(1)]);
    $b = new FakeSource(2, [$this->jpeg(2)]);

    $first = $this->service($entries, [1, 2], [$a, $b])->getCurrentFrameFile();
    $this->assertSame(1, $first?->getSourceId());

    $second = $this->service($entries, [1, 2], [$b])->getCurrentFrameFile();
    $this->assertSame(2, $second?->getSourceId());
  }

  // Files that can't be reached

  public function testMovesOnWhenCurrentFileIsUnreachable(): void
  {
    $entries = new InMemoryEntryMapper();
    $entries->createEntry(1, 7, 1);
    $service = $this->service($entries, [2], [new FakeSource(1, [$this->jpeg(1), $this->jpeg(2)])]);

    $this->assertSame(2, $service->getCurrentFrameFile()?->getFileId());
    $this->assertSame([1, 2], $entries->getUsedFileIds(7));
  }

  public function testSkipsUnreachableCandidates(): void
  {
    $entries = new InMemoryEntryMapper();
    // Selection method "latest" would pick file 1 first
    $service = $this->service($entries, [2], [new FakeSource(1, [$this->jpeg(1), $this->jpeg(2)])]);

    $this->assertSame(2, $service->getCurrentFrameFile()?->getFileId());
    $this->assertSame([2], $entries->getUsedFileIds(7));
  }

  public function testStartsNewCycleWhenOnlyUnreachableFilesAreUnused(): void
  {
    $entries = new InMemoryEntryMapper();
    $entries->createEntry(2, 7, 1);
    $entries->expireAll();
    $service = $this->service($entries, [2], [new FakeSource(1, [$this->jpeg(1), $this->jpeg(2)])]);

    $this->assertSame(2, $service->getCurrentFrameFile()?->getFileId());
    // The old entry was reset, only the new one remains
    $this->assertCount(1, $entries->all());
  }

  public function testReturnsNullWhenNoFileIsReachable(): void
  {
    $entries = new InMemoryEntryMapper();
    $entries->createEntry(1, 7, 1);
    $entries->expireAll();
    $service = $this->service($entries, [], [new FakeSource(1, [$this->jpeg(1), $this->jpeg(2)])]);

    $this->assertNull($service->getCurrentFrameFile());
    // A new cycle was attempted once, then it gave up
    $this->assertSame([], $entries->all());
  }

  public function testSkipsFilesWhoseOwnerCannotBeResolved(): void
  {
    $userFolder = $this->userFolder();
    $userFolder->method('getById')->willReturn([$this->createStub(File::class)]);
    $rootFolder = $this->createStub(IRootFolder::class);
    $rootFolder->method('getUserFolder')->willReturnCallback(function (string $userUid) use ($userFolder) {
      if ($userUid === 'deleted-user') {
        throw new NotPermittedException('User does not exist');
      }
      return $userFolder;
    });
    $source = new FakeSource(1, [
      new SourceFile(1, 1, 'deleted-user', 'image/jpeg', 0, 200, null),
      new SourceFile(1, 2, 'bob', 'image/jpeg', 0, 100, null),
    ]);

    $service = $this->serviceWithRootFolder(new InMemoryEntryMapper(), $rootFolder, [$source], SourceMixing::Pool);

    $this->assertSame(2, $service->getCurrentFrameFile()?->getFileId());
  }

  // Behavior shared by every mixing mode

  #[DataProvider('allMixingModes')]
  public function testReturnsNullWhenAllSourcesUnavailable(SourceMixing $mixing): void
  {
    $entries = new InMemoryEntryMapper();
    $service = $this->service($entries, [1], [new FakeSource(1, [$this->jpeg(1)], available: false)], $mixing);

    $this->assertNull($service->getCurrentFrameFile());
    $this->assertSame([], $entries->all());
  }

  #[DataProvider('allMixingModes')]
  public function testReturnsNullWhenSourcesBecomeUnavailableAfterAPick(SourceMixing $mixing): void
  {
    $entries = new InMemoryEntryMapper();
    $a = new FakeSource(1, [$this->jpeg(1), $this->jpeg(2)]);
    $service = $this->service($entries, [1, 2], [$a], $mixing);

    $this->assertSame(1, $service->getCurrentFrameFile()?->getFileId());
    $a->setAvailable(false);
    $entries->expireAll();

    $this->assertNull($service->getCurrentFrameFile());
  }

  #[DataProvider('allMixingModes')]
  public function testReturnsNullWhenNoFileIsDisplayable(SourceMixing $mixing): void
  {
    $entries = new InMemoryEntryMapper();
    $service = $this->service($entries, [1, 2], [new FakeSource(1, [
      new SourceFile(1, 1, 'bob', 'video/mp4', 0, 0, null),
      new SourceFile(1, 2, 'bob', 'image/svg+xml', 0, 0, null),
    ])], $mixing);

    $this->assertNull($service->getCurrentFrameFile());
    $this->assertSame([], $entries->all());
  }

  #[DataProvider('allMixingModes')]
  public function testSingleSourceStartsNewCycleWhenAllShown(SourceMixing $mixing): void
  {
    $entries = new InMemoryEntryMapper();
    $service = $this->service($entries, [1, 2], [new FakeSource(1, [$this->jpeg(1), $this->jpeg(2)])], $mixing);

    $this->assertSame([1, 2, 1], $this->fileIds($this->pickMany($service, $entries, 3)));
  }

  #[DataProvider('allMixingModes')]
  public function testUnavailableSourcesAreSkipped(SourceMixing $mixing): void
  {
    $service = $this->service(new InMemoryEntryMapper(), [1, 3], [
      new FakeSource(1, [$this->jpeg(1)], available: false),
      new FakeSource(2, [$this->jpeg(3)]),
    ], $mixing);

    $this->assertSame(3, $service->getCurrentFrameFile()?->getFileId());
  }

  // Pool mixing

  public function testPoolCombinesSourcesAndDedupesByFileId(): void
  {
    $entries = new InMemoryEntryMapper();
    $service = $this->service($entries, [1, 2, 3], [
      new FakeSource(1, [$this->jpeg(1), $this->jpeg(2)]),
      new FakeSource(2, [$this->jpeg(2), $this->jpeg(3)]),
    ]);

    $picked = $this->pickMany($service, $entries, 3);

    // File 2 is in both sources: it is shown once, and the first source by position owns it
    $this->assertSame([[1, 1], [2, 1], [3, 2]], array_map(fn (SourceFile $f) => [$f->getFileId(), $f->getSourceId()], $picked));
    $this->assertSame([[1, 1], [2, 1], [3, 2]], array_map(fn (Entry $e) => [$e->getFileId(), $e->getSourceId()], $entries->all()));
  }

  public function testPoolStartsNewCycleWhenAllShown(): void
  {
    $entries = new InMemoryEntryMapper();
    $service = $this->service($entries, [1, 2], [
      new FakeSource(1, [$this->jpeg(1)]),
      new FakeSource(2, [$this->jpeg(2)]),
    ]);

    $this->assertSame([1, 2, 1], $this->fileIds($this->pickMany($service, $entries, 3)));
    // The new cycle cleared both earlier entries, so only the new pick remains
    $this->assertSame([1], $entries->getUsedFileIds(7));
  }

  // Alternate and sequential mixing

  #[DataProvider('turnTakingMixingModes')]
  public function testFallsBackToFrameResetWhenEveryAvailableSourceIsBlocked(SourceMixing $mixing): void
  {
    $entries = new InMemoryEntryMapper();
    $a = new FakeSource(1, [$this->jpeg(1)]);
    $service = $this->service($entries, [1], [$a, new FakeSource(2, [$this->jpeg(1)])], $mixing);

    $this->assertSame(1, $service->getCurrentFrameFile()?->getSourceId());
    $a->setAvailable(false);
    $entries->expireAll();

    $picked = $service->getCurrentFrameFile();
    $this->assertSame(1, $picked?->getFileId());
    $this->assertSame(2, $picked?->getSourceId());
  }

  public function testAlternateTakesTurnsInPositionOrder(): void
  {
    $entries = new InMemoryEntryMapper();
    $service = $this->service($entries, [1, 2, 3, 4], [
      new FakeSource(1, [$this->jpeg(1), $this->jpeg(2)]),
      new FakeSource(2, [$this->jpeg(3), $this->jpeg(4)]),
    ], SourceMixing::Alternate);

    $this->assertSame([1, 2, 1, 2], $this->sourceIds($this->pickMany($service, $entries, 4)));
  }

  public function testAlternateResetsOnlyTheExhaustedSource(): void
  {
    $entries = new InMemoryEntryMapper();
    $service = $this->service($entries, [1, 3, 4], [
      new FakeSource(1, [$this->jpeg(1)]),
      new FakeSource(2, [$this->jpeg(3), $this->jpeg(4)]),
    ], SourceMixing::Alternate);

    $this->assertSame([1, 3, 1], $this->fileIds($this->pickMany($service, $entries, 3)));
    $this->assertContains(3, $entries->getUsedFileIds(7));

    $entries->expireAll();
    $this->assertSame(4, $service->getCurrentFrameFile()?->getFileId());
  }

  public function testAlternateSkipsSourceWhoseFilesAreTakenByOtherSources(): void
  {
    $entries = new InMemoryEntryMapper();
    $service = $this->service($entries, [1, 2], [
      new FakeSource(1, [$this->jpeg(1), $this->jpeg(2)]),
      new FakeSource(2, [$this->jpeg(1)]),
    ], SourceMixing::Alternate);

    $picked = $this->pickMany($service, $entries, 2);

    $this->assertSame([[1, 1], [2, 1]], array_map(fn (SourceFile $f) => [$f->getFileId(), $f->getSourceId()], $picked));
    // Source 2 never had entries, so nothing of it was deleted
    $this->assertCount(2, $entries->all());
  }

  public function testSequentialStaysOnSourceUntilExhausted(): void
  {
    $entries = new InMemoryEntryMapper();
    $service = $this->service($entries, [1, 2, 3], [
      new FakeSource(1, [$this->jpeg(1), $this->jpeg(2)]),
      new FakeSource(2, [$this->jpeg(3)]),
    ], SourceMixing::Sequential);

    $this->assertSame([1, 1, 2, 1], $this->sourceIds($this->pickMany($service, $entries, 4)));
  }

  public function testSequentialMovesOnWhenCurrentSourceBecomesUnavailable(): void
  {
    $entries = new InMemoryEntryMapper();
    $a = new FakeSource(1, [$this->jpeg(1), $this->jpeg(2)]);
    $service = $this->service($entries, [1, 2, 3], [$a, new FakeSource(2, [$this->jpeg(3)])], SourceMixing::Sequential);

    $this->assertSame(1, $service->getCurrentFrameFile()?->getSourceId());
    $a->setAvailable(false);
    $entries->expireAll();

    $this->assertSame(2, $service->getCurrentFrameFile()?->getSourceId());
  }

  // Displayability

  public function testIsDisplayable(): void
  {
    $service = $this->service(new InMemoryEntryMapper(), [], []);

    $this->assertTrue($service->isDisplayable(new SourceFile(1, 1, 'bob', 'image/jpeg', 0, 0, null)));
    $this->assertFalse($service->isDisplayable(new SourceFile(1, 1, 'bob', 'video/mp4', 0, 0, null)));
    $this->assertFalse($service->isDisplayable(new SourceFile(1, 1, 'bob', 'image/svg+xml', 0, 0, null)));
  }

  // Helpers

  /**
   * @param int[] $reachable file ids that resolve to a node
   * @param FrameSource[] $sources
   */
  private function service(InMemoryEntryMapper $entries, array $reachable, array $sources, SourceMixing $mixing = SourceMixing::Pool): PhotoFrameService
  {
    $userFolder = $this->userFolder();
    $userFolder->method('getById')->willReturnCallback(
      fn (int $fileId) => in_array($fileId, $reachable, true) ? [$this->createStub(File::class)] : []
    );
    $rootFolder = $this->createStub(IRootFolder::class);
    $rootFolder->method('getUserFolder')->willReturn($userFolder);

    return $this->serviceWithRootFolder($entries, $rootFolder, $sources, $mixing);
  }

  /**
   * @param FrameSource[] $sources
   */
  private function serviceWithRootFolder(InMemoryEntryMapper $entries, IRootFolder $rootFolder, array $sources, SourceMixing $mixing): PhotoFrameService
  {
    $preview = $this->createStub(IPreview::class);
    $preview->method('isMimeSupported')->willReturnCallback(fn (string $mime) => $mime === 'image/jpeg');

    return new PhotoFrameService(
      $entries,
      $this->createStub(FileMetadataService::class),
      $rootFolder,
      $preview,
      $this->frame($mixing),
      $sources,
    );
  }

  private function frame(SourceMixing $mixing): Frame
  {
    $frame = new Frame();
    $frame->setId(7);
    $frame->setUserUid('alice');
    $frame->setSourceMixing($mixing->value);
    $frame->setRotationUnit(RotationUnit::Hour->value);
    $frame->setRotationsPerUnit(1);
    $frame->setStartDayAt('00:00');
    $frame->setEndDayAt('00:00');
    $frame->setSelectionMethod(SelectionMethod::Latest->value);
    $frame->setFavorNewAdditions(false);
    $frame->setTimezone(new \DateTimeZone('UTC'));
    return $frame;
  }

  private function userFolder()
  {
    // getUserFolder() returns IUserFolder on newer Nextcloud versions
    return $this->createStub(interface_exists(IUserFolder::class) ? IUserFolder::class : Folder::class);
  }

  /**
   * Earlier ids get higher capture timestamps, so "latest" picks them in list order.
   */
  private function jpeg(int $fileId): SourceFile
  {
    return new SourceFile(1, $fileId, 'bob', 'image/jpeg', 0, 1000 - $fileId, null);
  }

  /**
   * Picks $count times, expiring the current entry in between.
   * @return SourceFile[]
   */
  private function pickMany(PhotoFrameService $service, InMemoryEntryMapper $entries, int $count): array
  {
    $picked = [];
    for ($i = 0; $i < $count; $i++) {
      if ($i > 0) {
        $entries->expireAll();
      }
      $picked[] = $service->getCurrentFrameFile();
    }
    return $picked;
  }

  /**
   * @param SourceFile[] $files
   * @return int[]
   */
  private function fileIds(array $files): array
  {
    return array_map(fn (SourceFile $file) => $file->getFileId(), $files);
  }

  /**
   * @param SourceFile[] $files
   * @return int[]
   */
  private function sourceIds(array $files): array
  {
    return array_map(fn (SourceFile $file) => $file->getSourceId(), $files);
  }
}

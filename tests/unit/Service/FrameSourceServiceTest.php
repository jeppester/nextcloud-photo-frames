<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Tests\Service;

use OCA\PhotoFrames\Db\Frame;
use OCA\PhotoFrames\Db\Source;
use OCA\PhotoFrames\Db\SourceMapper;
use OCA\PhotoFrames\Service\FrameSourceService;
use OCA\PhotoFrames\Source\Album\AlbumMapper;
use OCA\PhotoFrames\Source\Album\AlbumSource;
use PHPUnit\Framework\TestCase;

class FrameSourceServiceTest extends TestCase
{
  private function existing(int $id): Source
  {
    $s = new Source();
    $s->setId($id);
    return $s;
  }

  private function fresh(int $albumId): Source
  {
    $s = new Source();
    $s->setAlbumId($albumId);
    return $s;
  }

  public function testParseSourcesReadsExistingAndNewAndIgnoresMalformed(): void
  {
    $result = FrameSourceService::parseSources([
      ['id' => '5', 'albumId' => '3'],
      ['albumId' => '7'],
      ['folderId' => '9'],
      ['albumId' => 'x'],
      'album:5',
    ]);

    $this->assertCount(2, $result);
    $this->assertSame(5, $result[0]->getId());
    $this->assertNull($result[0]->getAlbumId());
    $this->assertSame(0, $result[0]->getPosition());
    $this->assertNull($result[1]->getId());
    $this->assertSame(7, $result[1]->getAlbumId());
    $this->assertSame(1, $result[1]->getPosition());
  }

  public function testParseSourcesReturnsEmptyForNonArray(): void
  {
    $this->assertSame([], FrameSourceService::parseSources('3'));
  }

  public function testValidateRejectsEmptyList(): void
  {
    $service = new FrameSourceService($this->createMock(SourceMapper::class), $this->createMock(AlbumMapper::class));
    $this->expectException(\InvalidArgumentException::class);
    $service->validate('alice', []);
  }

  public function testValidateRejectsNewInaccessibleAlbum(): void
  {
    $albums = $this->createMock(AlbumMapper::class);
    $albums->method('isAccessibleBy')->willReturnCallback(fn(string $uid, int $albumId) => $albumId !== 2);
    $service = new FrameSourceService($this->createMock(SourceMapper::class), $albums);

    $this->expectException(\InvalidArgumentException::class);
    $service->validate('alice', [$this->existing(1), $this->fresh(2)]);
  }

  public function testValidateDoesNotCheckExistingSources(): void
  {
    $albums = $this->createMock(AlbumMapper::class);
    $albums->expects($this->never())->method('isAccessibleBy');
    $service = new FrameSourceService($this->createMock(SourceMapper::class), $albums);

    $service->validate('alice', [$this->existing(1)]);
    $this->addToAssertionCount(1);
  }

  public function testValidateAcceptsNewAccessibleAlbum(): void
  {
    $albums = $this->createMock(AlbumMapper::class);
    $albums->expects($this->once())->method('isAccessibleBy')->with('alice', 2)->willReturn(true);
    $service = new FrameSourceService($this->createMock(SourceMapper::class), $albums);

    $service->validate('alice', [$this->fresh(2)]);
  }

  private function frame(): Frame
  {
    $frame = new Frame();
    $frame->setId(7);
    return $frame;
  }

  public function testForFrameWrapsGivenRowsWithoutLoadingThem(): void
  {
    $sources = $this->createMock(SourceMapper::class);
    $sources->expects($this->never())->method('findByFrameId');
    $service = new FrameSourceService($sources, $this->createMock(AlbumMapper::class));

    $result = $service->forFrame($this->frame(), [$this->existing(2), $this->existing(1)]);

    $this->assertContainsOnlyInstancesOf(AlbumSource::class, $result);
    $this->assertSame([2, 1], array_map(fn (AlbumSource $source) => $source->getId(), $result));
  }

  public function testForFrameLoadsRowsWhenNoneAreGiven(): void
  {
    $sources = $this->createMock(SourceMapper::class);
    $sources->expects($this->once())->method('findByFrameId')->with(7)->willReturn([$this->existing(3), $this->existing(4)]);
    $service = new FrameSourceService($sources, $this->createMock(AlbumMapper::class));

    $result = $service->forFrame($this->frame());

    $this->assertContainsOnlyInstancesOf(AlbumSource::class, $result);
    $this->assertSame([3, 4], array_map(fn (AlbumSource $source) => $source->getId(), $result));
  }
}

<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Tests\Service;

use OCA\PhotoFrames\Tests\Fakes\FakeSource;
use OCA\PhotoFrames\Db\Frame;
use OCA\PhotoFrames\Db\Source;
use OCA\PhotoFrames\Service\FramePresenterService;
use OCA\PhotoFrames\Source\Album\Album;
use OCA\PhotoFrames\Source\Album\AlbumMapper;
use OCA\PhotoFrames\Source\Album\AlbumSource;
use OCP\IURLGenerator;
use PHPUnit\Framework\TestCase;

class FramePresenterServiceTest extends TestCase
{
  private function makeFrame(): Frame
  {
    $frame = new Frame();
    $frame->setId(7);
    $frame->setUserUid('alice');
    $frame->setShareToken('token');
    return $frame;
  }

  private function albumSource(int $id, int $albumId, Frame $frame, AlbumMapper $albums): AlbumSource
  {
    $row = new Source();
    $row->setId($id);
    $row->setAlbumId($albumId);
    return new AlbumSource($row, $frame, $albums);
  }

  public function testPresentsAlbumSourcesWithLabelsAndAvailability(): void
  {
    $albums = $this->createMock(AlbumMapper::class);
    $albums->method('findAvailableAlbum')->willReturnCallback(fn(string $uid, int $albumId) => $albumId === 10 ? new Album(10, 'Kids') : null);
    $frame = $this->makeFrame();
    $presenter = new FramePresenterService($this->createMock(IURLGenerator::class));

    $data = $presenter->presentFrame($frame, [
      $this->albumSource(1, 10, $frame, $albums),
      $this->albumSource(2, 20, $frame, $albums),
    ]);

    $this->assertSame([
      ['id' => 1, 'albumId' => 10, 'label' => 'Kids', 'available' => true],
      ['id' => 2, 'albumId' => 20, 'label' => '(unavailable album)', 'available' => false],
    ], $data['sources']);
  }

  public function testPresentsSourceOfUnknownKindWithoutKindFields(): void
  {
    $presenter = new FramePresenterService($this->createMock(IURLGenerator::class));

    $this->assertSame(
      ['id' => 3, 'label' => 'Fake 3', 'available' => false],
      $presenter->presentSource(new FakeSource(3, [], false)),
    );
  }

  public function testPresentsFrameWithoutSourcesAsEmptyList(): void
  {
    $presenter = new FramePresenterService($this->createMock(IURLGenerator::class));

    $this->assertSame([], $presenter->presentFrame($this->makeFrame())['sources']);
  }
}

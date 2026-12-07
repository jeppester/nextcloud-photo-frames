<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Tests\Source\Album;

use OCA\PhotoFrames\Db\Frame;
use OCA\PhotoFrames\Db\Source;
use OCA\PhotoFrames\Source\Album\Album;
use OCA\PhotoFrames\Source\Album\AlbumFile;
use OCA\PhotoFrames\Source\Album\AlbumMapper;
use OCA\PhotoFrames\Source\Album\AlbumSource;
use PHPUnit\Framework\TestCase;

class AlbumSourceTest extends TestCase
{
  private function makeSource(int $id, int $albumId): Source
  {
    $source = new Source();
    $source->setId($id);
    $source->setAlbumId($albumId);
    return $source;
  }

  private function makeFrame(): Frame
  {
    $frame = new Frame();
    $frame->setUserUid('alice');
    return $frame;
  }

  public function testIsAvailableLooksUpAlbumForFrameOwner(): void
  {
    $mapper = $this->createMock(AlbumMapper::class);
    $mapper->expects($this->once())->method('findAvailableAlbum')->with('alice', 42)->willReturn(null);

    $source = new AlbumSource($this->makeSource(5, 42), $this->makeFrame(), $mapper);

    $this->assertFalse($source->isAvailable());
    $this->assertFalse($source->isAvailable()); // memoised: mapper called once
  }

  public function testAvailabilityAndLabelShareOneLookup(): void
  {
    $mapper = $this->createMock(AlbumMapper::class);
    $mapper->expects($this->once())->method('findAvailableAlbum')->with('alice', 42)->willReturn(new Album(42, 'Kids'));

    $source = new AlbumSource($this->makeSource(5, 42), $this->makeFrame(), $mapper);

    $this->assertTrue($source->isAvailable());
    $this->assertSame('Kids', $source->getLabel());
  }

  public function testGetFilesTagsFilesWithSourceId(): void
  {
    $mapper = $this->createMock(AlbumMapper::class);
    $mapper->method('getFiles')->with(42)->willReturn([
      new AlbumFile(1, 'alice', 'image/jpeg', 10, 20),
      new AlbumFile(2, 'alice', 'image/jpeg', 10, 20),
    ]);

    $source = new AlbumSource($this->makeSource(5, 42), $this->makeFrame(), $mapper);
    $files = $source->getFiles();

    $this->assertCount(2, $files);
    foreach ($files as $file) {
      $this->assertSame(5, $file->getSourceId());
    }
  }

  public function testGetFileTagsFileWithSourceId(): void
  {
    $mapper = $this->createMock(AlbumMapper::class);
    $mapper->method('getFiles')->with(42, [7])->willReturn([new AlbumFile(7, 'alice', 'image/jpeg', 10, 20)]);

    $source = new AlbumSource($this->makeSource(5, 42), $this->makeFrame(), $mapper);

    $this->assertSame(5, $source->getFile(7)->getSourceId());
  }

  public function testGetFileCopiesAlbumFileFields(): void
  {
    $mapper = $this->createMock(AlbumMapper::class);
    $mapper->method('getFiles')->with(42, [7])->willReturn([new AlbumFile(7, 'bob', 'image/png', 10, 20)]);

    $file = (new AlbumSource($this->makeSource(5, 42), $this->makeFrame(), $mapper))->getFile(7);

    $this->assertSame(7, $file->getFileId());
    $this->assertSame('bob', $file->getUserUid());
    $this->assertSame('image/png', $file->getMimeType());
    $this->assertSame(10, $file->getAddedAtTimestamp());
    $this->assertSame(20, $file->getCapturedAtTimestamp()); // mtime until metadata says otherwise
    $this->assertNull($file->getPlace());
  }

  public function testGetFileReturnsNullWhenFileIsNotInAlbum(): void
  {
    $mapper = $this->createMock(AlbumMapper::class);
    $mapper->method('getFiles')->with(42, [7])->willReturn([]);

    $source = new AlbumSource($this->makeSource(5, 42), $this->makeFrame(), $mapper);

    $this->assertNull($source->getFile(7));
  }

  public function testGetLabelFallsBackForUnavailableAlbum(): void
  {
    $mapper = $this->createMock(AlbumMapper::class);
    $mapper->method('findAvailableAlbum')->willReturn(null);

    $source = new AlbumSource($this->makeSource(5, 42), $this->makeFrame(), $mapper);

    $this->assertSame('(unavailable album)', $source->getLabel());
  }
}

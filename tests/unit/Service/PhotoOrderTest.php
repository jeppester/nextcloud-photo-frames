<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Tests\Service;

use OCA\PhotoFrames\Db\Frame;
use OCA\PhotoFrames\Db\SelectionMethod;
use OCA\PhotoFrames\Service\PhotoOrder;
use OCA\PhotoFrames\Source\SourceFile;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhotoOrderTest extends TestCase
{
  public static function deterministicOrders(): array
  {
    return [
      'latest' => [SelectionMethod::Latest, [1, 2, 3, 4, 5, 6]],
      'oldest' => [SelectionMethod::Oldest, [6, 5, 4, 3, 2, 1]],
    ];
  }

  /**
   * @param int[] $expectedIds
   */
  #[DataProvider('deterministicOrders')]
  public function testSortsBySelectionMethod(SelectionMethod $method, array $expectedIds): void
  {
    $sorted = $this->order($method)->sort($this->scrambled($this->filesInLatestOrder()));

    $this->assertSame($expectedIds, $this->fileIds($sorted));
  }

  public function testRandomKeepsEveryFile(): void
  {
    $ids = $this->fileIds($this->order(SelectionMethod::Random)->sort($this->filesInLatestOrder()));

    sort($ids);
    $this->assertSame([1, 2, 3, 4, 5, 6], $ids);
  }

  public function testFavorNewAdditionsMovesRecentFilesFirstAndKeepsOrderWithinGroups(): void
  {
    $weekAgo = (new \DateTime('-1 week'))->getTimestamp();
    $day = 24 * 3600;
    $old = [$this->addedAt(1, $weekAgo - 5 * $day), $this->addedAt(2, $weekAgo - 2 * $day), $this->addedAt(3, $weekAgo - 4 * $day)];
    $new = [$this->addedAt(4, $weekAgo + 1 * $day), $this->addedAt(5, $weekAgo + 2 * $day)];

    $sorted = PhotoOrder::favorNewAdditions([$old[0], $new[0], $old[1], $old[2], $new[1]]);

    $this->assertSame([4, 5, 1, 2, 3], $this->fileIds($sorted));
  }

  public function testSortAppliesFavorNewAdditionsWhenEnabled(): void
  {
    $recent = $this->addedAt(1, time());
    $older = new SourceFile(1, 2, 'admin', 'image/jpg', 0, 2000000000, null); // captured later, so "latest" puts it first

    $this->assertSame([2, 1], $this->fileIds($this->order(SelectionMethod::Latest)->sort([$recent, $older])));
    $this->assertSame([1, 2], $this->fileIds($this->order(SelectionMethod::Latest, favorNewAdditions: true)->sort([$recent, $older])));
  }

  private function order(SelectionMethod $method, bool $favorNewAdditions = false): PhotoOrder
  {
    $frame = new Frame();
    $frame->setSelectionMethod($method->value);
    $frame->setFavorNewAdditions($favorNewAdditions);
    return new PhotoOrder($frame);
  }

  /**
   * Files 1-6 in "latest" order: captured descending, ties broken by added descending.
   * @return SourceFile[]
   */
  private function filesInLatestOrder(): array
  {
    return [
      new SourceFile(1, 1, 'admin', 'image/jpg', 1600025000, 1700025000, null),
      new SourceFile(1, 2, 'admin', 'image/jpg', 1600020000, 1700025000, null),
      new SourceFile(1, 3, 'admin', 'image/jpg', 1600015000, 1700025000, null),
      new SourceFile(1, 4, 'admin', 'image/jpg', 1600020000, 1700020000, null),
      new SourceFile(1, 5, 'admin', 'image/jpg', 1600015000, 1700020000, null),
      new SourceFile(1, 6, 'admin', 'image/jpg', 1600025000, 1700015000, null),
    ];
  }

  /**
   * A fixed scramble with no file in its sorted position, and with tied files in the wrong order,
   * so a sort that ignores the tiebreak fails too.
   * @param SourceFile[] $files
   * @return SourceFile[]
   */
  private function scrambled(array $files): array
  {
    return array_map(fn (int $index) => $files[$index], [4, 2, 5, 1, 3, 0]);
  }

  private function addedAt(int $fileId, int $addedAt): SourceFile
  {
    return new SourceFile(1, $fileId, 'admin', 'image/jpg', $addedAt, 1600000000, null);
  }

  /**
   * @param SourceFile[] $files
   * @return int[]
   */
  private function fileIds(array $files): array
  {
    return array_map(fn (SourceFile $file) => $file->getFileId(), $files);
  }
}

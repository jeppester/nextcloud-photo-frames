<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Tests\Db;

use OCA\PhotoFrames\Db\Frame;
use OCA\PhotoFrames\Db\RotationUnit;
use OCA\PhotoFrames\Db\SelectionMethod;
use OCA\PhotoFrames\Db\SourceMixing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FrameEnumsTest extends TestCase
{
  /**
   * Each case: the enum, the value it falls back to, and a valid non-default value.
   */
  public static function enums(): array
  {
    return [
      'source mixing' => [SourceMixing::class, SourceMixing::Pool, SourceMixing::Sequential],
      'selection method' => [SelectionMethod::class, SelectionMethod::Latest, SelectionMethod::Random],
      'rotation unit' => [RotationUnit::class, RotationUnit::Hour, RotationUnit::Minute],
    ];
  }

  #[DataProvider('enums')]
  public function testParseAcceptsKnownValues(string $enum, \BackedEnum $default, \BackedEnum $other): void
  {
    $this->assertSame($other, $enum::parse($other->value));
  }

  #[DataProvider('enums')]
  public function testParseFallsBackForUnknownOrMissingValues(string $enum, \BackedEnum $default, \BackedEnum $other): void
  {
    $this->assertSame($default, $enum::parse('bogus'));
    $this->assertSame($default, $enum::parse(null));
    $this->assertSame($default, $enum::parse(['pool']));
  }

  public function testFrameExposesTypedValues(): void
  {
    $frame = new Frame();
    $frame->setSourceMixing('alternate');
    $frame->setSelectionMethod('oldest');
    $frame->setRotationUnit('day');

    $this->assertSame(SourceMixing::Alternate, $frame->sourceMixing());
    $this->assertSame(SelectionMethod::Oldest, $frame->selectionMethod());
    $this->assertSame(RotationUnit::Day, $frame->rotationUnit());
    // The column values themselves stay strings, as QBMapper persists through the getters
    $this->assertSame('alternate', $frame->getSourceMixing());
  }
}

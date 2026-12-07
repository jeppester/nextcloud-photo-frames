<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Tests\Service;

use OCA\PhotoFrames\Db\Entry;
use OCA\PhotoFrames\Db\Frame;
use OCA\PhotoFrames\Db\RotationUnit;
use OCA\PhotoFrames\Service\RotationSchedule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RotationScheduleTest extends TestCase
{
  private const DAY = '2026-03-10';

  /**
   * Each case: the frame's rotation settings, then pairs of [entry created at, expected expiry].
   * Times are on a fixed UTC day; "24:00" is midnight at the end of it.
   */
  public static function schedules(): array
  {
    return [
      '1 per hour' => [RotationUnit::Hour, 1, '06:30', '20:00', [
        ['01:02', '07:30'],
        ['12:45', '13:30'],
        ['19:31', '24:00'],
      ]],
      '2 per hour' => [RotationUnit::Hour, 2, '06:30', '20:00', [
        ['01:02', '07:00'],
        ['07:02', '07:30'],
        ['12:45', '13:00'],
        ['19:31', '24:00'],
      ]],
      '6 per hour' => [RotationUnit::Hour, 6, '06:55', '20:00', [
        ['06:50', '07:05'],
        ['07:09', '07:15'],
        ['12:45', '12:55'],
        ['19:54', '19:55'],
        ['19:55', '24:00'],
      ]],
      '1 per day' => [RotationUnit::Day, 1, '06:30', '20:00', [
        ['01:02', '24:00'],
        ['12:45', '24:00'],
        ['19:31', '24:00'],
      ]],
      '2 per day' => [RotationUnit::Day, 2, '06:00', '20:00', [
        ['02:02', '13:00'],
        ['12:59', '13:00'],
        ['13:01', '24:00'],
        ['19:31', '24:00'],
      ]],
      '3 per day' => [RotationUnit::Day, 3, '07:00', '22:00', [
        ['02:02', '12:00'],
        ['11:59', '12:00'],
        ['12:01', '17:00'],
        ['16:59', '17:00'],
        ['17:01', '24:00'],
        ['22:01', '24:00'],
      ]],
      '4 per day, all day' => [RotationUnit::Day, 4, '00:00', '24:00', [
        ['02:02', '06:00'],
        ['05:59', '06:00'],
        ['06:01', '12:00'],
        ['11:59', '12:00'],
        ['12:01', '18:00'],
        ['17:59', '18:00'],
        ['18:01', '24:00'],
        ['23:59', '24:00'],
      ]],
      '3 per minute' => [RotationUnit::Minute, 3, '06:31', '08:00', [
        ['01:02:00', '06:31:20'],
        ['06:31:20', '06:31:40'],
        ['07:59:45', '24:00'],
      ]],
      'end of day at 00:00 means midnight' => [RotationUnit::Day, 2, '00:00', '00:00', [
        ['00:00:20', '12:00'],
        ['15:00:23', '24:00'],
      ]],
    ];
  }

  /**
   * @param array<array{string, string}> $createdAndExpected
   */
  #[DataProvider('schedules')]
  public function testGetEntryExpiry(RotationUnit $unit, int $perUnit, string $startDayAt, string $endDayAt, array $createdAndExpected): void
  {
    $schedule = new RotationSchedule($this->frame($unit, $perUnit, $startDayAt, $endDayAt));

    foreach ($createdAndExpected as [$createdAt, $expected]) {
      $this->assertEquals($this->utc($expected), $schedule->getEntryExpiry($this->entryCreatedAt($this->utc($createdAt))), "entry created at $createdAt");
    }
  }

  public function testIsExpired(): void
  {
    $schedule = new RotationSchedule($this->frame(RotationUnit::Hour, 1, '00:00', '00:00'));

    $this->assertTrue($schedule->isExpired($this->entryCreatedAt(new \DateTime('-2 hours'))));
    $this->assertFalse($schedule->isExpired($this->entryCreatedAt(new \DateTime())));
  }

  private function frame(RotationUnit $unit, int $perUnit, string $startDayAt, string $endDayAt): Frame
  {
    $frame = new Frame();
    $frame->setRotationUnit($unit->value);
    $frame->setRotationsPerUnit($perUnit);
    $frame->setStartDayAt($startDayAt);
    $frame->setEndDayAt($endDayAt);
    $frame->setTimezone(new \DateTimeZone('UTC'));
    return $frame;
  }

  private function entryCreatedAt(\DateTime $createdAt): Entry
  {
    $entry = new Entry();
    $entry->setCreatedAt($createdAt);
    return $entry;
  }

  /**
   * A time of day on a fixed UTC date, so results don't depend on today's date or the default timezone.
   */
  private function utc(string $time): \DateTime
  {
    return new \DateTime(self::DAY . ' ' . $time, new \DateTimeZone('UTC'));
  }
}

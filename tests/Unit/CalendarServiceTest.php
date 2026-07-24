<?php

declare(strict_types=1);

namespace HR\LeaveManager\Tests\Unit;

use HR\LeaveManager\Services\CalendarService;
use PHPUnit\Framework\TestCase;

class CalendarServiceTest extends TestCase
{
    private CalendarService $service;

    protected function setUp(): void
    {
        $this->service = new CalendarService();
    }

    public function testWorkingDaysExcludesWeekends(): void
    {
        $start = new \DateTimeImmutable('2026-07-25');
        $end   = new \DateTimeImmutable('2026-07-26');

        $this->assertSame(0, $this->service->calculateWorkingDays($start, $end));
    }

    public function testWorkingDaysExcludesHolidays(): void
    {
        $start = new \DateTimeImmutable('2026-12-24');
        $end   = new \DateTimeImmutable('2026-12-28');

        $days = $this->service->calculateWorkingDays($start, $end);
        $this->assertSame(3, $days);
    }

    public function testWorkingDaysFullWeek(): void
    {
        $start = new \DateTimeImmutable('2026-07-27');
        $end   = new \DateTimeImmutable('2026-07-31');

        $this->assertSame(5, $this->service->calculateWorkingDays($start, $end));
    }

    public function testHolidayDetection(): void
    {
        $this->assertTrue($this->service->isHoliday(new \DateTimeImmutable('2026-01-01')));
        $this->assertFalse($this->service->isHoliday(new \DateTimeImmutable('2026-01-02')));
    }

    public function testWeekendDetection(): void
    {
        $this->assertTrue($this->service->isWeekend(new \DateTimeImmutable('2026-07-25')));
        $this->assertFalse($this->service->isWeekend(new \DateTimeImmutable('2026-07-27')));
    }
}

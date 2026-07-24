<?php

declare(strict_types=1);

namespace HR\LeaveManager\Tests\Unit;

use HR\LeaveManager\Models\LeaveRequest;
use HR\LeaveManager\Models\LeaveType;
use PHPUnit\Framework\TestCase;

class LeaveRequestTest extends TestCase
{
    public function testOverlapDetection(): void
    {
        $a = new LeaveRequest(1, 1, LeaveType::Vacation, new \DateTimeImmutable('2026-08-10'), new \DateTimeImmutable('2026-08-14'), 5);
        $b = new LeaveRequest(2, 1, LeaveType::Vacation, new \DateTimeImmutable('2026-08-12'), new \DateTimeImmutable('2026-08-16'), 5);

        $this->assertTrue($a->overlaps($b));
    }

    public function testNoOverlap(): void
    {
        $a = new LeaveRequest(1, 1, LeaveType::Vacation, new \DateTimeImmutable('2026-08-10'), new \DateTimeImmutable('2026-08-14'), 5);
        $b = new LeaveRequest(2, 1, LeaveType::Vacation, new \DateTimeImmutable('2026-08-17'), new \DateTimeImmutable('2026-08-21'), 5);

        $this->assertFalse($a->overlaps($b));
    }

    public function testSameIdDoesNotOverlap(): void
    {
        $a = new LeaveRequest(1, 1, LeaveType::Vacation, new \DateTimeImmutable('2026-08-10'), new \DateTimeImmutable('2026-08-14'), 5);

        $this->assertFalse($a->overlaps($a));
    }
}

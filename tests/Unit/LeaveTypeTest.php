<?php

declare(strict_types=1);

namespace HR\LeaveManager\Tests\Unit;

use HR\LeaveManager\Models\LeaveType;
use PHPUnit\Framework\TestCase;

class LeaveTypeTest extends TestCase
{
    public function testVacationRequiresAdvanceNotice(): void
    {
        $this->assertTrue(LeaveType::Vacation->requiresAdvanceNotice());
    }

    public function testSickDoesNotRequireAdvanceNotice(): void
    {
        $this->assertFalse(LeaveType::Sick->requiresAdvanceNotice());
    }

    public function testMaternityDoesNotRequireAdvanceNotice(): void
    {
        $this->assertFalse(LeaveType::Maternity->requiresAdvanceNotice());
    }

    public function testVacationConsumesBalance(): void
    {
        $this->assertTrue(LeaveType::Vacation->consumesBalance());
    }

    public function testSickDoesNotConsumeBalance(): void
    {
        $this->assertFalse(LeaveType::Sick->consumesBalance());
    }

    public function testMaternityDoesNotConsumeBalance(): void
    {
        $this->assertFalse(LeaveType::Maternity->consumesBalance());
    }

    public function testSickIsPriority(): void
    {
        $this->assertTrue(LeaveType::Sick->isPriority());
    }

    public function testVacationIsNotPriority(): void
    {
        $this->assertFalse(LeaveType::Vacation->isPriority());
    }
}

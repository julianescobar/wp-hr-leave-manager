<?php

declare(strict_types=1);

namespace HR\LeaveManager\Tests\Unit;

use HR\LeaveManager\Models\LeaveStatus;
use PHPUnit\Framework\TestCase;

class LeaveStatusTest extends TestCase
{
    public function testValidTransitions(): void
    {
        $this->assertTrue(LeaveStatus::canTransition('pending', 'approved'));
        $this->assertTrue(LeaveStatus::canTransition('pending', 'rejected'));
    }

    public function testInvalidTransitions(): void
    {
        $this->assertFalse(LeaveStatus::canTransition('approved', 'rejected'));
        $this->assertFalse(LeaveStatus::canTransition('rejected', 'approved'));
        $this->assertFalse(LeaveStatus::canTransition('approved', 'pending'));
    }

    public function testValidStatuses(): void
    {
        $this->assertTrue(LeaveStatus::isValid('pending'));
        $this->assertTrue(LeaveStatus::isValid('approved'));
        $this->assertTrue(LeaveStatus::isValid('rejected'));
        $this->assertTrue(LeaveStatus::isValid('sync_pending'));
        $this->assertFalse(LeaveStatus::isValid('invalid'));
    }
}

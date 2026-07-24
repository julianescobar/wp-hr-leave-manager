<?php

declare(strict_types=1);

namespace HR\LeaveManager\Tests\Unit;

use HR\LeaveManager\Models\ContractType;
use PHPUnit\Framework\TestCase;

class ContractTypeTest extends TestCase
{
    public function testFullTimeAnnualDays(): void
    {
        $days = ContractType::FullTime->annualDays();

        $this->assertSame(15, $days['vacation']);
        $this->assertSame(15, $days['sick']);
        $this->assertSame(5, $days['personal']);
        $this->assertSame(16, $days['maternity']);
    }

    public function testPartTimeAnnualDays(): void
    {
        $days = ContractType::PartTime->annualDays();

        $this->assertSame(8, $days['vacation']);
        $this->assertSame(8, $days['sick']);
        $this->assertSame(3, $days['personal']);
        $this->assertSame(8, $days['maternity']);
    }

    public function testTemporaryAnnualDays(): void
    {
        $days = ContractType::Temporary->annualDays();

        $this->assertSame(5, $days['vacation']);
        $this->assertSame(5, $days['sick']);
        $this->assertSame(2, $days['personal']);
        $this->assertSame(0, $days['maternity']);
    }
}

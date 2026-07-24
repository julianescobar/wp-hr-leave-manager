<?php

declare(strict_types=1);

namespace HR\LeaveManager\Tests\Unit;

use HR\LeaveManager\Contracts\EmployeeRepositoryInterface;
use HR\LeaveManager\Models\ContractType;
use HR\LeaveManager\Models\Employee;
use HR\LeaveManager\Models\LeaveType;
use HR\LeaveManager\Services\AccumulationService;
use PHPUnit\Framework\TestCase;

class AccumulationServiceTest extends TestCase
{
    private AccumulationService $service;

    protected function setUp(): void
    {
        $repository = $this->createMock(EmployeeRepositoryInterface::class);
        $this->service = new AccumulationService($repository);
    }

    public function testFullTimeMonthlyAccrual(): void
    {
        $this->assertSame(1.0, $this->service->getMonthlyAccrual(ContractType::FullTime, LeaveType::Vacation));
        $this->assertSame(1.0, $this->service->getMonthlyAccrual(ContractType::FullTime, LeaveType::Sick));
        $this->assertSame(0.0, $this->service->getMonthlyAccrual(ContractType::FullTime, LeaveType::Personal));
        $this->assertSame(1.0, $this->service->getMonthlyAccrual(ContractType::FullTime, LeaveType::Maternity));
    }

    public function testPartTimeMonthlyAccrual(): void
    {
        $this->assertSame(0.0, $this->service->getMonthlyAccrual(ContractType::PartTime, LeaveType::Vacation));
        $this->assertSame(0.0, $this->service->getMonthlyAccrual(ContractType::PartTime, LeaveType::Maternity));
    }

    public function testTemporaryMaternityIsZero(): void
    {
        $this->assertSame(0.0, $this->service->getMonthlyAccrual(ContractType::Temporary, LeaveType::Maternity));
    }

    public function testCalculateAccruedBalance(): void
    {
        $repository = $this->createMock(EmployeeRepositoryInterface::class);
        $service = new AccumulationService($repository);

        $employee = new Employee(
            1, 'Test', ContractType::FullTime,
            new \DateTimeImmutable('2026-01-01'),
        );

        $asOf = new \DateTimeImmutable('2026-07-01');
        $result = $service->calculateAccruedBalance($employee, $asOf);

        $this->assertSame(6.0, $result->vacationBalance);
    }
}

<?php

declare(strict_types=1);

namespace HR\LeaveManager\Tests\Unit;

use HR\LeaveManager\Models\ContractType;
use HR\LeaveManager\Models\Employee;
use PHPUnit\Framework\TestCase;

class EmployeeTest extends TestCase
{
    public function testFromArray(): void
    {
        $data = [
            'id'              => 1,
            'name'            => 'Ana García',
            'contract_type'   => 'full_time',
            'hire_date'       => '2024-01-15',
            'vacation_balance' => 10,
            'personal_balance' => 3,
            'sick_balance'    => 15,
        ];

        $employee = Employee::fromArray($data);

        $this->assertSame(1, $employee->id);
        $this->assertSame('Ana García', $employee->name);
        $this->assertTrue($employee->contractType === ContractType::FullTime);
        $this->assertSame(10.0, $employee->vacationBalance);
    }

    public function testToArray(): void
    {
        $employee = new Employee(1, 'Test', ContractType::PartTime, new \DateTimeImmutable('2025-06-01'), vacationBalance: 5);

        $data = $employee->toArray();

        $this->assertSame(1, $data['id']);
        $this->assertSame('part_time', $data['contract_type']);
        $this->assertSame(5.0, $data['vacation_balance']);
    }
}

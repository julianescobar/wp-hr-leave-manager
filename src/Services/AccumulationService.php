<?php

declare(strict_types=1);

namespace HR\LeaveManager\Services;

use HR\LeaveManager\Contracts\EmployeeRepositoryInterface;
use HR\LeaveManager\Models\ContractType;
use HR\LeaveManager\Models\Employee;
use HR\LeaveManager\Models\LeaveType;

class AccumulationService
{
    private const MAX_CARRY_OVER = 5;

    public function __construct(
        private readonly EmployeeRepositoryInterface $employeeRepository,
    ) {
    }

    public function getMonthlyAccrual(ContractType $contract, LeaveType $leaveType): float
    {
        $annual = $contract->annualDays()[$leaveType->value] ?? 0;

        return floor($annual / 12);
    }

    public function calculateAccruedBalance(Employee $employee, \DateTimeImmutable $asOf = new \DateTimeImmutable()): Employee
    {
        $monthsWorked = $this->getMonthsWorked($employee, $asOf);
        $annualDays = $employee->contractType->annualDays();

        $employee->vacationBalance = $this->accrue($employee, LeaveType::Vacation, $monthsWorked, $annualDays);
        $employee->personalBalance = $this->accrue($employee, LeaveType::Personal, $monthsWorked, $annualDays);
        $employee->sickBalance = $this->accrue($employee, LeaveType::Sick, $monthsWorked, $annualDays);

        return $employee;
    }

    public function deductBalance(Employee $employee, LeaveType $leaveType, int $days): void
    {
        $field = match ($leaveType) {
            LeaveType::Vacation => 'vacationBalance',
            LeaveType::Personal => 'personalBalance',
            LeaveType::Sick     => 'sickBalance',
            default             => null,
        };

        if ($field === null) {
            return;
        }

        $employee->{$field} -= $days;
        $this->employeeRepository->save($employee);
    }

    private function getMonthsWorked(Employee $employee, \DateTimeImmutable $asOf): int
    {
        $diff = $employee->hireDate->diff($asOf);

        return ($diff->y * 12) + $diff->m;
    }

    private function accrue(Employee $employee, LeaveType $leaveType, int $monthsWorked, array $annualDays): float
    {
        $annual = $annualDays[$leaveType->value] ?? 0;
        $monthly = floor($annual / 12);

        return min($monthly * $monthsWorked, $annual + self::MAX_CARRY_OVER);
    }
}

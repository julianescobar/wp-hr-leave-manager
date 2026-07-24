<?php

declare(strict_types=1);

namespace HR\LeaveManager\Contracts;

use HR\LeaveManager\Models\Employee;

interface EmployeeRepositoryInterface
{
    public function findAll(): array;

    public function findById(int $id): ?Employee;

    public function save(Employee $employee): void;

    public function saveAll(array $employees): void;

    public function updateBalance(int $employeeId, string $leaveType, float $days): void;

    public function getConsumptionReport(int $employeeId): array;
}

<?php

declare(strict_types=1);

namespace HR\LeaveManager\Contracts;

use HR\LeaveManager\Models\LeaveRequest;

interface LeaveRequestRepositoryInterface
{
    public function findById(int $id): ?LeaveRequest;

    public function findByEmployee(int $employeeId, ?string $status = null): array;

    public function findOverlapping(int $employeeId, \DateTimeImmutable $start, \DateTimeImmutable $end, ?int $excludeId = null): array;

    public function findPendingByEmployee(int $employeeId): array;

    public function countByStatus(): array;

    public function getRequestsReport(?int $employeeId, ?string $leaveType, ?string $dateFrom, ?string $dateTo): array;

    public function save(LeaveRequest $request): int;

    public function updateStatus(int $id, string $status): bool;
}

<?php

declare(strict_types=1);

namespace HR\LeaveManager\Models;

class LeaveRequest
{
    public function __construct(
        public readonly int $id,
        public readonly int $employeeId,
        public readonly LeaveType $leaveType,
        public readonly \DateTimeImmutable $startDate,
        public readonly \DateTimeImmutable $endDate,
        public readonly int $days,
        public string $status = LeaveStatus::PENDING,
        public readonly ?string $notes = null,
        public ?\DateTimeImmutable $createdAt = null,
        public ?string $syncStatus = null,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: (int) ($data['id'] ?? 0),
            employeeId: (int) ($data['employee_id'] ?? 0),
            leaveType: LeaveType::from($data['leave_type'] ?? 'vacation'),
            startDate: new \DateTimeImmutable($data['start_date']),
            endDate: new \DateTimeImmutable($data['end_date']),
            days: (int) ($data['days'] ?? 0),
            status: (string) ($data['status'] ?? LeaveStatus::PENDING),
            notes: $data['notes'] ?? null,
            createdAt: isset($data['created_at']) ? new \DateTimeImmutable($data['created_at']) : null,
            syncStatus: $data['sync_status'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'id'          => $this->id,
            'employee_id' => $this->employeeId,
            'leave_type'  => $this->leaveType->value,
            'start_date'  => $this->startDate->format('Y-m-d'),
            'end_date'    => $this->endDate->format('Y-m-d'),
            'days'        => $this->days,
            'status'      => $this->status,
            'notes'       => $this->notes,
        ];
    }

    public function overlaps(self $other): bool
    {
        if ($this->id === $other->id) {
            return false;
        }

        return $this->startDate <= $other->endDate && $this->endDate >= $other->startDate;
    }
}

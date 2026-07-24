<?php

declare(strict_types=1);

namespace HR\LeaveManager\Models;

class Employee
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly ContractType $contractType,
        public readonly \DateTimeImmutable $hireDate,
        public float $vacationBalance = 0,
        public float $personalBalance = 0,
        public float $sickBalance = 0,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: (int) ($data['id'] ?? 0),
            name: (string) ($data['name'] ?? ''),
            contractType: ContractType::from($data['contract_type'] ?? 'full_time'),
            hireDate: new \DateTimeImmutable($data['hire_date'] ?? 'now'),
            vacationBalance: (float) ($data['vacation_balance'] ?? 0),
            personalBalance: (float) ($data['personal_balance'] ?? 0),
            sickBalance: (float) ($data['sick_balance'] ?? 0),
        );
    }

    public function toArray(): array
    {
        return [
            'id'               => $this->id,
            'name'             => $this->name,
            'contract_type'    => $this->contractType->value,
            'hire_date'        => $this->hireDate->format('Y-m-d'),
            'vacation_balance' => $this->vacationBalance,
            'personal_balance' => $this->personalBalance,
            'sick_balance'     => $this->sickBalance,
        ];
    }
}

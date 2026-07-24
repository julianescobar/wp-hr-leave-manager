<?php

declare(strict_types=1);

namespace HR\LeaveManager\Models;

enum ContractType: string
{
    case FullTime  = 'full_time';
    case PartTime  = 'part_time';
    case Temporary = 'temporary';

    public function label(): string
    {
        return match ($this) {
            self::FullTime  => __('Full time', 'wp-hr-leave-manager'),
            self::PartTime  => __('Part time', 'wp-hr-leave-manager'),
            self::Temporary => __('Temporary', 'wp-hr-leave-manager'),
        };
    }

    public function annualDays(): array
    {
        return match ($this) {
            self::FullTime => [
                LeaveType::Vacation->value  => 15,
                LeaveType::Sick->value      => 15,
                LeaveType::Personal->value  => 5,
                LeaveType::Maternity->value => 16,
            ],
            self::PartTime => [
                LeaveType::Vacation->value  => 8,
                LeaveType::Sick->value      => 8,
                LeaveType::Personal->value  => 3,
                LeaveType::Maternity->value => 8,
            ],
            self::Temporary => [
                LeaveType::Vacation->value  => 5,
                LeaveType::Sick->value      => 5,
                LeaveType::Personal->value  => 2,
                LeaveType::Maternity->value => 0,
            ],
        };
    }
}

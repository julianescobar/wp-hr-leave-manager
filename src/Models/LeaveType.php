<?php

declare(strict_types=1);

namespace HR\LeaveManager\Models;

enum LeaveType: string
{
    case Vacation  = 'vacation';
    case Sick      = 'sick';
    case Personal  = 'personal';
    case Maternity = 'maternity';

    public function label(): string
    {
        return match ($this) {
            self::Vacation  => __('Vacation', 'wp-hr-leave-manager'),
            self::Sick      => __('Sick', 'wp-hr-leave-manager'),
            self::Personal  => __('Personal', 'wp-hr-leave-manager'),
            self::Maternity => __('Maternity/Paternity', 'wp-hr-leave-manager'),
        };
    }

    public function requiresAdvanceNotice(): bool
    {
        return match ($this) {
            self::Sick, self::Maternity => false,
            default => true,
        };
    }

    public function consumesBalance(): bool
    {
        return match ($this) {
            self::Sick, self::Maternity => false,
            default => true,
        };
    }

    public function isPriority(): bool
    {
        return match ($this) {
            self::Sick, self::Maternity => true,
            default => false,
        };
    }
}

<?php

declare(strict_types=1);

namespace HR\LeaveManager\Models;

class LeaveStatus
{
    public const PENDING      = 'pending';
    public const APPROVED     = 'approved';
    public const REJECTED     = 'rejected';
    public const SYNC_PENDING = 'sync_pending';

    public const VALID_STATUSES = [
        self::PENDING,
        self::APPROVED,
        self::REJECTED,
        self::SYNC_PENDING,
    ];

    public static function isValid(string $status): bool
    {
        return in_array($status, self::VALID_STATUSES, true);
    }

    public static function canTransition(string $from, string $to): bool
    {
        if ($from === self::PENDING && in_array($to, [self::APPROVED, self::REJECTED], true)) {
            return true;
        }

        return false;
    }
}

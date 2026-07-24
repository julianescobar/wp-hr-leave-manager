<?php

declare(strict_types=1);

namespace HR\LeaveManager\Exceptions;

class AdvanceNoticeException extends \DomainException
{
    public function __construct(int $minimumDays)
    {
        parent::__construct(
            sprintf(
                __('Leave must be requested at least %d days in advance.', 'wp-hr-leave-manager'),
                $minimumDays
            )
        );
    }
}

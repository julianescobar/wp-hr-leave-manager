<?php

declare(strict_types=1);

namespace HR\LeaveManager\Exceptions;

class InvalidDateRangeException extends \InvalidArgumentException
{
    public function __construct()
    {
        parent::__construct(
            __('End date cannot be before start date.', 'wp-hr-leave-manager')
        );
    }
}

<?php

declare(strict_types=1);

namespace HR\LeaveManager\Exceptions;

class NoWorkingDaysException extends \InvalidArgumentException
{
    public function __construct()
    {
        parent::__construct(
            __('Date range must include at least one working day.', 'wp-hr-leave-manager')
        );
    }
}

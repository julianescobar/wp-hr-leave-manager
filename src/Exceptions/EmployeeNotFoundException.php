<?php

declare(strict_types=1);

namespace HR\LeaveManager\Exceptions;

class EmployeeNotFoundException extends \RuntimeException
{
    public function __construct(int $employeeId)
    {
        parent::__construct(
            sprintf(__('Employee #%d not found.', 'wp-hr-leave-manager'), $employeeId)
        );
    }
}

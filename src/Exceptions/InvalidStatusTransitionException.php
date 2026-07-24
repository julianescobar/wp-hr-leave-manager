<?php

declare(strict_types=1);

namespace HR\LeaveManager\Exceptions;

class InvalidStatusTransitionException extends \DomainException
{
    public function __construct(string $currentStatus)
    {
        parent::__construct(
            sprintf(
                __('Cannot change status from "%s". Only pending requests can be approved or rejected.', 'wp-hr-leave-manager'),
                $currentStatus
            )
        );
    }
}

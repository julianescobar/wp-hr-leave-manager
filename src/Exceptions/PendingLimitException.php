<?php

declare(strict_types=1);

namespace HR\LeaveManager\Exceptions;

class PendingLimitException extends \DomainException
{
    public function __construct()
    {
        parent::__construct(
            __('You already have a pending request. Wait until it is resolved.', 'wp-hr-leave-manager')
        );
    }
}

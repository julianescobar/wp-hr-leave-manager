<?php

declare(strict_types=1);

namespace HR\LeaveManager\Exceptions;

class InsufficientBalanceException extends \DomainException
{
    public function __construct(
        public readonly float $available,
        public readonly int $requested,
    ) {
        $message = sprintf(
            __('Insufficient balance. You have %d days available, but requested %d.', 'wp-hr-leave-manager'),
            $available,
            $requested
        );
        parent::__construct($message);
    }
}

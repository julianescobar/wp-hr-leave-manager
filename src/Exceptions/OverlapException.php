<?php

declare(strict_types=1);

namespace HR\LeaveManager\Exceptions;

class OverlapException extends \DomainException
{
    public function __construct()
    {
        parent::__construct(
            __('This request overlaps with an existing approved or pending request.', 'wp-hr-leave-manager')
        );
    }
}

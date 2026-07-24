<?php

declare(strict_types=1);

namespace HR\LeaveManager\Exceptions;

class RequestNotFoundException extends \RuntimeException
{
    public function __construct(int $requestId)
    {
        parent::__construct(
            sprintf(__('Leave request #%d not found.', 'wp-hr-leave-manager'), $requestId)
        );
    }
}

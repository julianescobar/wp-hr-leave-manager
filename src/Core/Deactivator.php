<?php

declare(strict_types=1);

namespace HR\LeaveManager\Core;

class Deactivator
{
    public static function deactivate(): void
    {
        flush_rewrite_rules();
    }
}

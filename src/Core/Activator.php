<?php

declare(strict_types=1);

namespace HR\LeaveManager\Core;

class Activator
{
    public static function activate(): void
    {
        flush_rewrite_rules();
    }
}

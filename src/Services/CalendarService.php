<?php

declare(strict_types=1);

namespace HR\LeaveManager\Services;

class CalendarService
{
    private const HOLIDAYS_OPTION = 'hr_lm_holidays';

    private const DEFAULT_HOLIDAYS = [
        '2026-01-01',
        '2026-05-01',
        '2026-07-20',
        '2026-08-07',
        '2026-10-18',
        '2026-11-01',
        '2026-12-08',
        '2026-12-25',
    ];

    public function getHolidays(): array
    {
        $holidays = get_option(self::HOLIDAYS_OPTION, self::DEFAULT_HOLIDAYS);

        if (is_string($holidays)) {
            $lines = explode("\n", $holidays);
            $holidays = array_filter(array_map('trim', $lines));
        }

        return array_map('strval', (array) $holidays);
    }

    public function calculateWorkingDays(\DateTimeImmutable $start, \DateTimeImmutable $end): int
    {
        $holidays = $this->getHolidays();
        $days = 0;
        $current = $start;

        while ($current <= $end) {
            if ((int) $current->format('N') < 6 && !in_array($current->format('Y-m-d'), $holidays, true)) {
                $days++;
            }

            $current = $current->modify('+1 day');
        }

        return apply_filters('hr_working_days_calculation', $days, $start, $end, $holidays);
    }

    public function isHoliday(\DateTimeImmutable $date): bool
    {
        return in_array($date->format('Y-m-d'), $this->getHolidays(), true);
    }

    public function isWeekend(\DateTimeImmutable $date): bool
    {
        return (int) $date->format('N') >= 6;
    }
}

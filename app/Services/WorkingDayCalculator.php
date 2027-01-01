<?php

namespace App\Services;

use App\Models\BacklogItem;
use Carbon\CarbonInterface;

class WorkingDayCalculator
{
    public function __construct(private readonly ?string $timezone = null) {}

    /**
     * Count Mon-Fri working days elapsed in the half-open interval ($start, $end],
     * normalized to start-of-day in the configured display timezone.
     */
    public function workingDaysBetween(CarbonInterface $start, ?CarbonInterface $end = null): int
    {
        $timezone = $this->timezone ?? (string) config('app.display_timezone', 'Asia/Phnom_Penh');
        $startDay = $start->copy()->setTimezone($timezone)->startOfDay();
        $endDay = ($end ?? now())->copy()->setTimezone($timezone)->startOfDay();

        if ($endDay->lessThanOrEqualTo($startDay)) {
            return 0;
        }

        $totalDays = (int) $startDay->diffInDays($endDay);
        $fullWeeks = intdiv($totalDays, 7);
        $workingDays = $fullWeeks * 5;
        $remainder = $totalDays % 7;

        $cursor = $startDay->copy()->addDays($fullWeeks * 7);

        for ($i = 0; $i < $remainder; $i++) {
            $cursor->addDay();

            if ($cursor->isWeekday()) {
                $workingDays++;
            }
        }

        return $workingDays;
    }

    /**
     * Return the age of a backlog item in its current status in Mon-Fri working days.
     */
    public function cardAgeInWorkingDays(BacklogItem $item, ?CarbonInterface $now = null): int
    {
        $enteredAt = $item->column_entered_at ?? $item->created_at;

        if ($enteredAt === null) {
            return 0;
        }

        return $this->workingDaysBetween($enteredAt, $now);
    }

    /**
     * Return the duration a backlog item has been blocked in Mon-Fri working days.
     */
    public function daysBlockedInWorkingDays(BacklogItem $item, ?CarbonInterface $now = null): int
    {
        if ($item->blocked_since === null) {
            return 0;
        }

        return $this->workingDaysBetween($item->blocked_since, $now);
    }
}

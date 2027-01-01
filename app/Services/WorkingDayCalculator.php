<?php

namespace App\Services;

use App\Models\BacklogItem;
use Carbon\CarbonInterface;

class WorkingDayCalculator
{
    /**
     * Count Mon-Fri working days elapsed in the half-open interval ($start, $end],
     * normalized to start-of-day.
     */
    public function workingDaysBetween(CarbonInterface $start, ?CarbonInterface $end = null): int
    {
        $startDay = $start->copy()->startOfDay();
        $endDay = ($end ?? now())->copy()->startOfDay();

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

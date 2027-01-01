<?php

namespace Tests\Unit;

use App\Models\BacklogItem;
use App\Services\WorkingDayCalculator;
use Carbon\Carbon;
use Tests\TestCase;

class WorkingDayCalculatorTest extends TestCase
{
    private WorkingDayCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new WorkingDayCalculator;
    }

    public function test_same_day_returns_zero(): void
    {
        $mondayMorning = Carbon::parse('2026-01-05 09:00:00');
        $mondayEvening = Carbon::parse('2026-01-05 18:00:00');

        $this->assertSame(0, $this->calculator->workingDaysBetween($mondayMorning, $mondayEvening));
    }

    public function test_end_before_start_returns_zero(): void
    {
        $tuesday = Carbon::parse('2026-01-06 10:00:00');
        $monday = Carbon::parse('2026-01-05 10:00:00');

        $this->assertSame(0, $this->calculator->workingDaysBetween($tuesday, $monday));
    }

    public function test_weekdays_within_same_week(): void
    {
        $monday = Carbon::parse('2026-01-05 12:00:00');
        $tuesday = Carbon::parse('2026-01-06 12:00:00');
        $friday = Carbon::parse('2026-01-09 12:00:00');

        $this->assertSame(1, $this->calculator->workingDaysBetween($monday, $tuesday));
        $this->assertSame(4, $this->calculator->workingDaysBetween($monday, $friday));
    }

    public function test_weekends_are_excluded(): void
    {
        $friday = Carbon::parse('2026-01-09 17:00:00');
        $saturday = Carbon::parse('2026-01-10 09:00:00');
        $sunday = Carbon::parse('2026-01-11 23:00:00');
        $monday = Carbon::parse('2026-01-12 08:00:00');
        $tuesday = Carbon::parse('2026-01-13 08:00:00');

        $this->assertSame(0, $this->calculator->workingDaysBetween($friday, $saturday));
        $this->assertSame(0, $this->calculator->workingDaysBetween($friday, $sunday));
        $this->assertSame(1, $this->calculator->workingDaysBetween($friday, $monday));
        $this->assertSame(2, $this->calculator->workingDaysBetween($friday, $tuesday));
        $this->assertSame(1, $this->calculator->workingDaysBetween($saturday, $monday));
        $this->assertSame(0, $this->calculator->workingDaysBetween($saturday, $sunday));
    }

    public function test_multi_week_spans_count_five_days_per_week(): void
    {
        $monday = Carbon::parse('2026-01-05 09:00:00');
        $nextMonday = Carbon::parse('2026-01-12 09:00:00');
        $twoWeeksLaterWednesday = Carbon::parse('2026-01-21 09:00:00');

        $this->assertSame(5, $this->calculator->workingDaysBetween($monday, $nextMonday));
        $this->assertSame(12, $this->calculator->workingDaysBetween($monday, $twoWeeksLaterWednesday));
    }

    public function test_card_age_and_days_blocked_helpers(): void
    {
        $item = new BacklogItem;
        $item->setAttribute('column_entered_at', Carbon::parse('2026-01-08 10:00:00')); // Thursday
        $item->setAttribute('blocked_since', null);

        $monday = Carbon::parse('2026-01-12 10:00:00');

        $this->assertSame(2, $this->calculator->cardAgeInWorkingDays($item, $monday));
        $this->assertSame(0, $this->calculator->daysBlockedInWorkingDays($item, $monday));

        $item->setAttribute('blocked_since', Carbon::parse('2026-01-09 10:00:00')); // Friday
        $this->assertSame(1, $this->calculator->daysBlockedInWorkingDays($item, $monday));
    }
}

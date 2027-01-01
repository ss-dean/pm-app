<?php

namespace App\Enums;

enum BacklogItemPriority: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
    case Critical = 'critical';

    public function label(): string
    {
        return match ($this) {
            self::Low => 'Low',
            self::Medium => 'Medium',
            self::High => 'High',
            self::Critical => 'Critical',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Low => 'bg-[#F3F4F6] text-[#4B5563]',
            self::Medium => 'bg-[#FEF9C3] text-[#854D0E]',
            self::High => 'bg-[#FEE2E2] text-[#B91C1C]',
            self::Critical => 'bg-[#DC2626] text-[#FFFFFF]',
        };
    }
}

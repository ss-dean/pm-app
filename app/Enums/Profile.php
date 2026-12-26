<?php

namespace App\Enums;

enum Profile: string
{
    case Formal = 'formal';
    case Lite = 'lite';
    case Standard = 'standard';

    public function label(): string
    {
        return match ($this) {
            self::Formal => 'Formal',
            self::Lite => 'Lite',
            self::Standard => 'Standard',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Formal => 'bg-[#EFF6FF] text-[#2563EB] border border-[#BFDBFE]',
            self::Lite => 'bg-[#E0F2FE] text-[#0369A1] border border-[#BAE6FD]',
            self::Standard => 'bg-[#F3F4F6] text-[#4B5563] border border-[#E5E7EB]',
        };
    }

    public function hidesSprints(): bool
    {
        return $this === self::Lite;
    }
}

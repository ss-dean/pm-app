<?php

namespace App\Enums;

enum BacklogItemType: string
{
    case Epic = 'epic';
    case Story = 'story';
    case Task = 'task';
    case Bug = 'bug';

    public function label(): string
    {
        return match ($this) {
            self::Epic => 'Epic',
            self::Story => 'Story',
            self::Task => 'Task',
            self::Bug => 'Bug',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Epic => 'bg-[#EFF6FF] text-[#2563EB]',
            self::Story => 'bg-[#E0F2FE] text-[#0369A1]',
            self::Task => 'bg-[#F3F4F6] text-[#4B5563]',
            self::Bug => 'bg-[#FEE2E2] text-[#B91C1C]',
        };
    }
}

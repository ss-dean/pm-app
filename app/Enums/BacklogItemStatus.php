<?php

namespace App\Enums;

enum BacklogItemStatus: string
{
    case Todo = 'todo';
    case InProgress = 'in_progress';
    case Review = 'review';
    case Done = 'done';

    public function label(): string
    {
        return match ($this) {
            self::Todo => 'To do',
            self::InProgress => 'In progress',
            self::Review => 'Review',
            self::Done => 'Done',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Todo => 'bg-[#F3F4F6] text-[#4B5563]',
            self::InProgress => 'bg-[#EFF6FF] text-[#2563EB]',
            self::Review => 'bg-[#FEF9C3] text-[#854D0E]',
            self::Done => 'bg-[#DCFCE7] text-[#15803D]',
        };
    }

    public function defaultWipLimit(): ?int
    {
        return match ($this) {
            self::InProgress => 3,
            self::Review => 2,
            self::Todo, self::Done => null,
        };
    }

    /**
     * @return list<self>
     */
    public static function boardOrder(): array
    {
        return [
            self::Todo,
            self::InProgress,
            self::Review,
            self::Done,
        ];
    }
}

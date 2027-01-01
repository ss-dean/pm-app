<?php

namespace Database\Factories;

use App\Enums\BacklogItemStatus;
use App\Models\BacklogItem;
use App\Models\ItemStatusHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ItemStatusHistory>
 */
class ItemStatusHistoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'backlog_item_id' => BacklogItem::factory(),
            'from_status' => BacklogItemStatus::Todo,
            'to_status' => BacklogItemStatus::InProgress,
            'changed_by' => User::factory(),
            'note' => null,
            'changed_at' => now(),
        ];
    }
}

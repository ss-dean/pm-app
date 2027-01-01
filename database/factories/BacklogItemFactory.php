<?php

namespace Database\Factories;

use App\Enums\BacklogItemPriority;
use App\Enums\BacklogItemStatus;
use App\Enums\BacklogItemType;
use App\Models\BacklogItem;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BacklogItem>
 */
class BacklogItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'epic_id' => null,
            'key' => 'TMP-'.fake()->unique()->numberBetween(100, 99999),
            'type' => BacklogItemType::Story,
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'acceptance_criteria' => "- Given valid input\n- When submitted\n- Then persisted",
            'story_points' => fake()->randomElement([1, 2, 3, 5, 8]),
            'priority' => BacklogItemPriority::Medium,
            'assignee_id' => null,
            'status' => BacklogItemStatus::Todo,
            'position' => 0,
            'column_entered_at' => now(),
            'started_at' => null,
            'done_at' => null,
            'reopened_count' => 0,
            'blocked_reason' => null,
            'blocked_owner_id' => null,
            'blocked_since' => null,
        ];
    }

    public function epic(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => BacklogItemType::Epic,
            'epic_id' => null,
            'story_points' => null,
        ]);
    }

    public function story(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => BacklogItemType::Story,
        ]);
    }

    public function task(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => BacklogItemType::Task,
        ]);
    }

    public function bug(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => BacklogItemType::Bug,
        ]);
    }

    public function todo(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => BacklogItemStatus::Todo,
            'done_at' => null,
        ]);
    }

    public function inProgress(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => BacklogItemStatus::InProgress,
            'started_at' => now(),
            'done_at' => null,
        ]);
    }

    public function review(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => BacklogItemStatus::Review,
            'started_at' => now()->subDay(),
            'done_at' => null,
        ]);
    }

    public function done(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => BacklogItemStatus::Done,
            'started_at' => now()->subDays(2),
            'done_at' => now(),
        ]);
    }

    public function blocked(string $reason = 'Waiting on external dependency', ?User $owner = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'blocked_reason' => $reason,
            'blocked_owner_id' => $owner?->id ?? User::factory(),
            'blocked_since' => now(),
        ]);
    }
}

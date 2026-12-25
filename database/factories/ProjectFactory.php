<?php

namespace Database\Factories;

use App\Enums\Criticality;
use App\Enums\Profile;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => strtoupper(fake()->unique()->lexify('????')),
            'name' => fake()->sentence(3),
            'objective' => fake()->paragraph(),
            'team_size' => 5,
            'duration_weeks' => 8,
            'external_customer' => false,
            'has_signed_contract' => false,
            'criticality' => Criticality::Low,
            'suggested_profile' => Profile::Standard,
            'profile' => Profile::Standard,
            'profile_overridden' => false,
            'status' => ProjectStatus::Draft,
            'owner_id' => User::factory()->pm(),
        ];
    }

    public function formal(): static
    {
        return $this->state(fn (array $attributes): array => [
            'team_size' => 10,
            'duration_weeks' => 14,
            'external_customer' => true,
            'has_signed_contract' => true,
            'criticality' => Criticality::High,
            'suggested_profile' => Profile::Formal,
            'profile' => Profile::Formal,
            'profile_overridden' => false,
        ]);
    }

    public function lite(): static
    {
        return $this->state(fn (array $attributes): array => [
            'team_size' => 3,
            'duration_weeks' => 6,
            'external_customer' => false,
            'has_signed_contract' => false,
            'criticality' => Criticality::Low,
            'suggested_profile' => Profile::Lite,
            'profile' => Profile::Lite,
            'profile_overridden' => false,
        ]);
    }

    public function standard(): static
    {
        return $this->state(fn (array $attributes): array => [
            'team_size' => 5,
            'duration_weeks' => 8,
            'external_customer' => false,
            'has_signed_contract' => false,
            'criticality' => Criticality::Medium,
            'suggested_profile' => Profile::Standard,
            'profile' => Profile::Standard,
            'profile_overridden' => false,
        ]);
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ProjectStatus::Draft,
        ]);
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ProjectStatus::Active,
        ]);
    }
}

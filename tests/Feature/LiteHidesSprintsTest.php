<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiteHidesSprintsTest extends TestCase
{
    use RefreshDatabase;

    public function test_lite_overview_hides_sprints_link_and_shows_note(): void
    {
        $pm = User::factory()->pm()->create();
        $lite = Project::factory()->lite()->active()->create([
            'key' => 'RUN',
            'owner_id' => $pm->id,
        ]);

        $this->actingAs($pm)
            ->get(route('projects.show', $lite))
            ->assertOk()
            ->assertDontSee(route('projects.sprints', $lite), false)
            ->assertDontSee('data-testid="sprints-tab"', false)
            ->assertSee('Sprints hidden for Lite profile');
    }

    public function test_lite_sprints_route_returns_200_disabled_message(): void
    {
        $pm = User::factory()->pm()->create();
        $lite = Project::factory()->lite()->active()->create([
            'key' => 'RUN',
            'owner_id' => $pm->id,
        ]);

        $this->actingAs($pm)
            ->get(route('projects.sprints', $lite))
            ->assertOk()
            ->assertSee('Sprints are disabled for Lite projects')
            ->assertSee(route('projects.show', $lite), false);
    }

    public function test_standard_sprints_route_returns_200_without_disabled_message(): void
    {
        $pm = User::factory()->pm()->create();
        $standard = Project::factory()->standard()->active()->create([
            'key' => 'OPSINV',
            'owner_id' => $pm->id,
        ]);

        $this->actingAs($pm)
            ->get(route('projects.sprints', $standard))
            ->assertOk()
            ->assertDontSee('Sprints are disabled for Lite projects')
            ->assertSee('Sprints — coming in Week 3');
    }

    public function test_standard_overview_renders_sprints_tab_link(): void
    {
        $pm = User::factory()->pm()->create();
        $standard = Project::factory()->standard()->active()->create([
            'key' => 'OPSINV',
            'owner_id' => $pm->id,
        ]);

        $this->actingAs($pm)
            ->get(route('projects.show', $standard))
            ->assertOk()
            ->assertSee('data-testid="sprints-tab"', false)
            ->assertSee(route('projects.sprints', $standard), false);
    }
}

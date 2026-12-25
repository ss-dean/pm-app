<?php

namespace Tests\Feature;

use App\Enums\Criticality;
use App\Enums\Profile;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_projects(): void
    {
        $response = $this->get(route('projects.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_developer_cannot_get_create_or_post_store(): void
    {
        $developer = User::factory()->developer()->create();

        $this->actingAs($developer)
            ->get(route('projects.create'))
            ->assertForbidden();

        $this->actingAs($developer)
            ->post(route('projects.store'), [
                'key' => 'DEVPRJ',
                'name' => 'Unauthorized Project',
                'team_size' => 4,
                'duration_weeks' => 8,
                'external_customer' => false,
                'has_signed_contract' => false,
                'criticality' => Criticality::Low->value,
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('projects', ['key' => 'DEVPRJ']);
    }

    public function test_pm_creates_draft_project_without_override(): void
    {
        $pm = User::factory()->pm()->create();

        $response = $this->actingAs($pm)->post(route('projects.store'), [
            'key' => 'FINCOR',
            'name' => 'Core Banking Ledger',
            'objective' => 'Deliver audited settlement ledger.',
            'team_size' => 8,
            'duration_weeks' => 12,
            'external_customer' => '1',
            'has_signed_contract' => '1',
            'criticality' => Criticality::High->value,
        ]);

        $project = Project::where('key', 'FINCOR')->firstOrFail();

        $response->assertRedirect(route('projects.show', $project));
        $this->assertSame(ProjectStatus::Draft, $project->status);
        $this->assertSame(Profile::Formal, $project->suggested_profile);
        $this->assertSame(Profile::Formal, $project->profile);
        $this->assertFalse($project->profile_overridden);
        $this->assertSame($pm->id, $project->owner_id);
        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $pm->id,
            'project_role' => 'owner',
        ]);
    }

    public function test_pm_creates_project_with_profile_override(): void
    {
        $pm = User::factory()->pm()->create();

        $response = $this->actingAs($pm)->post(route('projects.store'), [
            'key' => 'RUN',
            'name' => 'Internal Runbook Refresh',
            'team_size' => 3,
            'duration_weeks' => 6,
            'external_customer' => '0',
            'has_signed_contract' => '0',
            'criticality' => Criticality::Low->value,
            'profile' => Profile::Standard->value,
        ]);

        $project = Project::where('key', 'RUN')->firstOrFail();

        $response->assertRedirect(route('projects.show', $project));
        $this->assertSame(Profile::Lite, $project->suggested_profile);
        $this->assertSame(Profile::Standard, $project->profile);
        $this->assertTrue($project->profile_overridden);
    }

    public function test_pm_activates_draft_and_activating_active_returns_422(): void
    {
        $pm = User::factory()->pm()->create();
        $project = Project::factory()->draft()->create(['owner_id' => $pm->id]);

        $this->actingAs($pm)
            ->post(route('projects.activate', $project))
            ->assertRedirect();

        $this->assertSame(ProjectStatus::Active, $project->refresh()->status);

        $this->actingAs($pm)
            ->post(route('projects.activate', $project))
            ->assertStatus(422);
    }

    public function test_developer_and_qa_index_shows_only_member_projects(): void
    {
        $developer = User::factory()->developer()->create();
        $qa = User::factory()->qa()->create();

        $memberProject = Project::factory()->standard()->active()->create([
            'key' => 'MEMPRJ',
            'name' => 'Member Visible Project',
        ]);
        $hiddenProject = Project::factory()->formal()->active()->create([
            'key' => 'HIDPRJ',
            'name' => 'Hidden Project',
        ]);

        $memberProject->users()->attach([
            $developer->id => ['project_role' => 'member'],
            $qa->id => ['project_role' => 'member'],
        ]);

        $this->actingAs($developer)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee($memberProject->name)
            ->assertDontSee($hiddenProject->name);

        $this->actingAs($qa)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee($memberProject->name)
            ->assertDontSee($hiddenProject->name);

        $this->actingAs($developer)
            ->get(route('projects.show', $hiddenProject))
            ->assertForbidden();
    }

    public function test_key_validation_rejects_lowercase_too_long_and_duplicate(): void
    {
        $pm = User::factory()->pm()->create();
        Project::factory()->create(['key' => 'DUPKEY']);

        $basePayload = [
            'name' => 'Validation Test Project',
            'team_size' => 4,
            'duration_weeks' => 8,
            'external_customer' => '0',
            'has_signed_contract' => '0',
            'criticality' => Criticality::Low->value,
        ];

        $this->actingAs($pm)
            ->post(route('projects.store'), array_merge($basePayload, ['key' => 'abc']))
            ->assertSessionHasErrors('key');

        $this->actingAs($pm)
            ->post(route('projects.store'), array_merge($basePayload, ['key' => 'ABCDEFG']))
            ->assertSessionHasErrors('key');

        $this->actingAs($pm)
            ->post(route('projects.store'), array_merge($basePayload, ['key' => 'DUPKEY']))
            ->assertSessionHasErrors('key');
    }

    public function test_pm_can_update_project_without_changing_key(): void
    {
        $pm = User::factory()->pm()->create();
        $project = Project::factory()->lite()->draft()->create([
            'key' => 'ORIG',
            'owner_id' => $pm->id,
        ]);

        $this->actingAs($pm)
            ->put(route('projects.update', $project), [
                'key' => 'CHANGE',
                'name' => 'Updated Name',
                'objective' => 'Updated objective',
                'team_size' => 8,
                'duration_weeks' => 10,
                'external_customer' => '0',
                'has_signed_contract' => '0',
                'criticality' => Criticality::Medium->value,
                'profile' => Profile::Standard->value,
            ])
            ->assertRedirect(route('projects.show', $project));

        $project->refresh();

        $this->assertSame('ORIG', $project->key);
        $this->assertSame('Updated Name', $project->name);
        $this->assertSame(Profile::Standard, $project->suggested_profile);
        $this->assertSame(Profile::Standard, $project->profile);
        $this->assertFalse($project->profile_overridden);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProjectDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_delete_project(): void
    {
        $admin = User::factory()->admin()->create();
        $project = Project::factory()->create(['key' => 'FINCOR', 'name' => 'Core Banking Ledger']);

        $response = $this->actingAs($admin)->delete(route('projects.destroy', $project), [
            'confirm_key' => 'FINCOR',
        ]);

        $response->assertRedirect(route('projects.index'));
        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    }

    public function test_pm_cannot_delete_owned_project(): void
    {
        $pm = User::factory()->pm()->create();
        $project = Project::factory()->create(['key' => 'PMOWN', 'owner_id' => $pm->id]);

        $this->actingAs($pm)
            ->delete(route('projects.destroy', $project), [
                'confirm_key' => 'PMOWN',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('projects', ['id' => $project->id]);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function nonAdminRolesProvider(): array
    {
        return [
            'product_owner' => [User::ROLE_PRODUCT_OWNER],
            'developer' => [User::ROLE_DEVELOPER],
            'qa' => [User::ROLE_QA],
        ];
    }

    #[DataProvider('nonAdminRolesProvider')]
    public function test_non_admin_roles_cannot_delete_project(string $role): void
    {
        $user = User::factory()->create(['role' => $role]);
        $project = Project::factory()->create(['key' => 'DELCHK']);
        $project->users()->attach($user->id, ['project_role' => 'member']);

        $this->actingAs($user)
            ->delete(route('projects.destroy', $project), [
                'confirm_key' => 'DELCHK',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('projects', ['id' => $project->id]);
    }

    public function test_wrong_confirm_key_fails_validation_and_keeps_project(): void
    {
        $admin = User::factory()->admin()->create();
        $project = Project::factory()->create(['key' => 'FINCOR']);

        $this->actingAs($admin)
            ->from(route('projects.show', $project))
            ->delete(route('projects.destroy', $project), [
                'confirm_key' => 'WRONG',
            ])
            ->assertSessionHasErrors('confirm_key');

        $this->assertDatabaseHas('projects', ['id' => $project->id]);
    }

    public function test_missing_confirm_key_fails_validation(): void
    {
        $admin = User::factory()->admin()->create();
        $project = Project::factory()->create(['key' => 'FINCOR']);

        $this->actingAs($admin)
            ->from(route('projects.show', $project))
            ->delete(route('projects.destroy', $project), [])
            ->assertSessionHasErrors('confirm_key');

        $this->assertDatabaseHas('projects', ['id' => $project->id]);
    }

    public function test_confirm_key_is_case_sensitive(): void
    {
        $admin = User::factory()->admin()->create();
        $project = Project::factory()->create(['key' => 'FINCOR']);

        $this->actingAs($admin)
            ->from(route('projects.show', $project))
            ->delete(route('projects.destroy', $project), [
                'confirm_key' => 'fincor',
            ])
            ->assertSessionHasErrors('confirm_key');

        $this->assertDatabaseHas('projects', ['id' => $project->id]);
    }

    public function test_deleting_project_cascades_project_user_memberships(): void
    {
        $admin = User::factory()->admin()->create();
        $pm = User::factory()->pm()->create();
        $developer = User::factory()->developer()->create();

        $project = Project::factory()->create([
            'key' => 'CASC',
            'owner_id' => $pm->id,
        ]);
        $project->users()->attach([
            $pm->id => ['project_role' => 'owner'],
            $developer->id => ['project_role' => 'member'],
        ]);

        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $developer->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('projects.destroy', $project), [
                'confirm_key' => 'CASC',
            ])
            ->assertRedirect(route('projects.index'));

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
        $this->assertDatabaseMissing('project_user', ['project_id' => $project->id]);
    }

    public function test_redirect_after_delete_flashes_project_key(): void
    {
        $admin = User::factory()->admin()->create();
        $project = Project::factory()->create(['key' => 'FLASHK', 'name' => 'Flash Test Project']);

        $response = $this->actingAs($admin)->delete(route('projects.destroy', $project), [
            'confirm_key' => 'FLASHK',
        ]);

        $response->assertRedirect(route('projects.index'));
        $response->assertSessionHas('status');
        $this->assertStringContainsString('FLASHK', (string) session('status'));
    }

    public function test_admin_remains_authenticated_after_delete(): void
    {
        $admin = User::factory()->admin()->create();
        $project = Project::factory()->create(['key' => 'SESS']);

        $this->actingAs($admin)
            ->delete(route('projects.destroy', $project), [
                'confirm_key' => 'SESS',
            ])
            ->assertRedirect(route('projects.index'));

        $this->assertAuthenticatedAs($admin);
    }
}

<?php

namespace Database\Seeders;

use App\Enums\Criticality;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use App\Services\ProjectProfileSuggester;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    /**
     * Seed the application's demo projects.
     */
    public function run(): void
    {
        $owner = User::where('email', 'pm@example.com')->firstOrFail();
        $developer = User::where('email', 'dev@example.com')->firstOrFail();
        $qa = User::where('email', 'qa@example.com')->firstOrFail();
        $suggester = app(ProjectProfileSuggester::class);

        $definitions = [
            [
                'key' => 'TMP',
                'name' => 'Treasury Modernization',
                'objective' => 'Deliver a PSD2-compliant treasury settlement portal for external banking partners with strict SLA reporting and audit trails.',
                'team_size' => 12,
                'duration_weeks' => 16,
                'external_customer' => true,
                'has_signed_contract' => true,
                'criticality' => Criticality::High,
                'status' => ProjectStatus::Active,
                'attach_team' => true,
            ],
            [
                'key' => 'FINCOR',
                'name' => 'Core Banking Ledger',
                'objective' => 'Build multi-currency settlement accounts, daily reconciliation exports, and role-audited ledger postings under fixed-scope contract governance.',
                'team_size' => 8,
                'duration_weeks' => 12,
                'external_customer' => true,
                'has_signed_contract' => true,
                'criticality' => Criticality::High,
                'status' => ProjectStatus::Draft,
                'attach_team' => false,
            ],
            [
                'key' => 'OPSINV',
                'name' => 'Warehouse Inventory Sync',
                'objective' => 'Build unified reporting views and scheduled CSV exports for internal warehouse and operations teams.',
                'team_size' => 6,
                'duration_weeks' => 8,
                'external_customer' => false,
                'has_signed_contract' => false,
                'criticality' => Criticality::Medium,
                'status' => ProjectStatus::Active,
                'attach_team' => false,
            ],
            [
                'key' => 'RUN',
                'name' => 'Internal Runbook Refresh',
                'objective' => 'Consolidate incident response runbooks and on-call escalation guides into a searchable internal portal.',
                'team_size' => 3,
                'duration_weeks' => 6,
                'external_customer' => false,
                'has_signed_contract' => false,
                'criticality' => Criticality::Low,
                'status' => ProjectStatus::Active,
                'attach_team' => true,
            ],
        ];

        foreach ($definitions as $definition) {
            $suggestion = $suggester->suggest(
                teamSize: $definition['team_size'],
                durationWeeks: $definition['duration_weeks'],
                externalCustomer: $definition['external_customer'],
                hasSignedContract: $definition['has_signed_contract'],
                criticality: $definition['criticality'],
            );

            $project = Project::updateOrCreate(
                ['key' => $definition['key']],
                [
                    'name' => $definition['name'],
                    'objective' => $definition['objective'],
                    'team_size' => $definition['team_size'],
                    'duration_weeks' => $definition['duration_weeks'],
                    'external_customer' => $definition['external_customer'],
                    'has_signed_contract' => $definition['has_signed_contract'],
                    'criticality' => $definition['criticality'],
                    'suggested_profile' => $suggestion['profile'],
                    'profile' => $suggestion['profile'],
                    'profile_overridden' => false,
                    'status' => $definition['status'],
                    'owner_id' => $owner->id,
                ],
            );

            $memberships = [
                $owner->id => ['project_role' => 'owner'],
            ];

            if ($definition['attach_team']) {
                $memberships[$developer->id] = ['project_role' => 'member'];
                $memberships[$qa->id] = ['project_role' => 'member'];
            }

            $project->users()->syncWithoutDetaching($memberships);
        }
    }
}

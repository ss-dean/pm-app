<?php

namespace Tests\Feature;

use App\Enums\BacklogItemPriority;
use App\Enums\BacklogItemStatus;
use App\Enums\BacklogItemType;
use App\Models\BacklogItem;
use App\Models\ItemStatusHistory;
use App\Models\Project;
use App\Models\User;
use App\Services\BacklogItemService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BacklogCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_backlog(): void
    {
        $project = Project::factory()->active()->create(['key' => 'TMP']);

        $this->get(route('projects.backlog.index', $project))
            ->assertRedirect(route('login'));
    }

    public function test_non_member_developer_cannot_view_backlog(): void
    {
        $project = Project::factory()->active()->create(['key' => 'TMP']);
        $outsider = User::factory()->developer()->create();

        $this->actingAs($outsider)
            ->get(route('projects.backlog.index', $project))
            ->assertForbidden();
    }

    public function test_pm_and_po_can_create_items_with_sequential_keys_that_never_reuse_after_delete(): void
    {
        $pm = User::factory()->pm()->create();
        $po = User::factory()->po()->create();
        $project = Project::factory()->active()->create(['key' => 'TMP', 'owner_id' => $pm->id]);
        $project->users()->attach([$pm->id => ['project_role' => 'owner'], $po->id => ['project_role' => 'member']]);

        $this->actingAs($pm)->post(route('projects.backlog.store', $project), [
            'type' => BacklogItemType::Epic->value,
            'title' => 'Core Platform Epic',
            'priority' => BacklogItemPriority::High->value,
        ])->assertRedirect(route('projects.backlog.index', $project));

        $epic = BacklogItem::where('key', 'TMP-1')->firstOrFail();
        $this->assertSame(BacklogItemType::Epic, $epic->type);
        $this->assertDatabaseHas('item_status_histories', [
            'backlog_item_id' => $epic->id,
            'from_status' => null,
            'to_status' => BacklogItemStatus::Todo->value,
            'changed_by' => $pm->id,
        ]);

        $this->actingAs($po)->post(route('projects.backlog.store', $project), [
            'type' => BacklogItemType::Story->value,
            'epic_id' => $epic->id,
            'title' => 'User Login Flow',
            'description' => 'Allow SSO login.',
            'acceptance_criteria' => '- Redirects back to dashboard',
            'story_points' => 5,
            'priority' => BacklogItemPriority::Critical->value,
            'assignee_id' => $po->id,
            'status' => BacklogItemStatus::Todo->value,
        ])->assertRedirect(route('projects.backlog.index', $project));

        $story = BacklogItem::where('key', 'TMP-2')->firstOrFail();
        $this->assertSame($epic->id, $story->epic_id);
        $this->assertSame(5, $story->story_points);
        $this->assertSame(BacklogItemPriority::Critical, $story->priority);

        // Delete TMP-2 and ensure the next created item gets TMP-3, not TMP-2.
        $this->actingAs($pm)
            ->delete(route('projects.backlog.destroy', [$project, $story]))
            ->assertRedirect(route('projects.backlog.index', $project));

        $this->actingAs($pm)->post(route('projects.backlog.store', $project), [
            'type' => BacklogItemType::Task->value,
            'title' => 'Write API docs',
            'priority' => BacklogItemPriority::Low->value,
        ])->assertRedirect(route('projects.backlog.index', $project));

        $this->assertDatabaseHas('backlog_items', [
            'project_id' => $project->id,
            'key' => 'TMP-3',
        ]);
    }

    public function test_developer_and_qa_members_can_view_backlog_but_cannot_create_update_delete_or_reorder(): void
    {
        $pm = User::factory()->pm()->create();
        $dev = User::factory()->developer()->create();
        $qa = User::factory()->qa()->create();
        $project = Project::factory()->active()->create(['key' => 'TMP', 'owner_id' => $pm->id]);
        $project->users()->attach([
            $pm->id => ['project_role' => 'owner'],
            $dev->id => ['project_role' => 'member'],
            $qa->id => ['project_role' => 'member'],
        ]);

        $item = BacklogItem::factory()->for($project)->create(['key' => 'TMP-1']);

        foreach ([$dev, $qa] as $member) {
            $this->actingAs($member)
                ->get(route('projects.backlog.index', $project))
                ->assertOk()
                ->assertSee('TMP-1');

            $this->actingAs($member)
                ->post(route('projects.backlog.store', $project), [
                    'type' => BacklogItemType::Task->value,
                    'title' => 'Unauthorized',
                    'priority' => BacklogItemPriority::Low->value,
                ])
                ->assertForbidden();

            $this->actingAs($member)
                ->put(route('projects.backlog.update', [$project, $item]), [
                    'type' => BacklogItemType::Task->value,
                    'title' => 'Edited',
                    'priority' => BacklogItemPriority::Low->value,
                ])
                ->assertForbidden();

            $this->actingAs($member)
                ->delete(route('projects.backlog.destroy', [$project, $item]))
                ->assertForbidden();

            $this->actingAs($member)
                ->postJson(route('projects.backlog.reorder', $project), [
                    'ordered_ids' => [$item->id],
                ])
                ->assertForbidden();
        }
    }

    public function test_epic_parent_must_be_same_project_epic_and_cannot_demote_epic_with_children(): void
    {
        $pm = User::factory()->pm()->create();
        $project = Project::factory()->active()->create(['key' => 'TMP', 'owner_id' => $pm->id]);
        $otherProject = Project::factory()->active()->create(['key' => 'OTH', 'owner_id' => $pm->id]);

        $otherEpic = BacklogItem::factory()->epic()->for($otherProject)->create(['key' => 'OTH-1']);
        $nonEpic = BacklogItem::factory()->story()->for($project)->create(['key' => 'TMP-1']);
        $epic = BacklogItem::factory()->epic()->for($project)->create(['key' => 'TMP-2']);
        BacklogItem::factory()->story()->for($project)->create(['key' => 'TMP-3', 'epic_id' => $epic->id]);

        $this->actingAs($pm)
            ->post(route('projects.backlog.store', $project), [
                'type' => BacklogItemType::Story->value,
                'epic_id' => $otherEpic->id,
                'title' => 'Cross project epic',
                'priority' => BacklogItemPriority::Medium->value,
            ])
            ->assertSessionHasErrors('epic_id');

        $this->actingAs($pm)
            ->post(route('projects.backlog.store', $project), [
                'type' => BacklogItemType::Task->value,
                'epic_id' => $nonEpic->id,
                'title' => 'Story as parent',
                'priority' => BacklogItemPriority::Medium->value,
            ])
            ->assertSessionHasErrors('epic_id');

        $this->actingAs($pm)
            ->put(route('projects.backlog.update', [$project, $epic]), [
                'type' => BacklogItemType::Story->value,
                'title' => $epic->title,
                'priority' => $epic->priority->value,
            ])
            ->assertSessionHasErrors('type');
    }

    public function test_reorder_persists_positions_and_rejects_cross_project_ids(): void
    {
        $pm = User::factory()->pm()->create();
        $project = Project::factory()->active()->create(['key' => 'TMP', 'owner_id' => $pm->id]);
        $otherProject = Project::factory()->active()->create(['key' => 'OTH', 'owner_id' => $pm->id]);

        $a = BacklogItem::factory()->for($project)->create(['key' => 'TMP-1', 'position' => 0]);
        $b = BacklogItem::factory()->for($project)->create(['key' => 'TMP-2', 'position' => 1]);
        $c = BacklogItem::factory()->for($project)->create(['key' => 'TMP-3', 'position' => 2]);
        $foreign = BacklogItem::factory()->for($otherProject)->create(['key' => 'OTH-1']);

        $this->actingAs($pm)
            ->postJson(route('projects.backlog.reorder', $project), [
                'ordered_ids' => [$c->id, $a->id, $b->id],
            ])
            ->assertOk();

        $this->assertSame(0, $c->fresh()->position);
        $this->assertSame(1, $a->fresh()->position);
        $this->assertSame(2, $b->fresh()->position);

        $this->actingAs($pm)
            ->postJson(route('projects.backlog.reorder', $project), [
                'ordered_ids' => [$a->id, $foreign->id],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('ordered_ids.1');
    }

    public function test_filtered_reorder_swaps_only_among_existing_positions(): void
    {
        $pm = User::factory()->pm()->create();
        $project = Project::factory()->active()->create(['key' => 'TMP', 'owner_id' => $pm->id]);

        $items = [];
        for ($i = 1; $i <= 8; $i++) {
            $items[$i] = BacklogItem::factory()->for($project)->create([
                'key' => "TMP-{$i}",
                'position' => $i - 1,
                'priority' => in_array($i, [3, 7], true) ? BacklogItemPriority::Medium : BacklogItemPriority::Low,
            ]);
        }

        // Filtered view (priority=medium) only sees TMP-3 and TMP-7; swapping them swaps positions 2 and 6.
        $this->actingAs($pm)
            ->postJson(route('projects.backlog.reorder', $project), [
                'ordered_ids' => [$items[7]->id, $items[3]->id],
            ])
            ->assertOk();

        $orderedKeys = $project->backlogItems()
            ->orderBy('position')
            ->orderBy('id')
            ->pluck('key')
            ->all();

        $this->assertSame(
            ['TMP-1', 'TMP-2', 'TMP-7', 'TMP-4', 'TMP-5', 'TMP-6', 'TMP-3', 'TMP-8'],
            $orderedKeys,
        );
    }

    public function test_backlog_treats_non_string_filters_as_empty(): void
    {
        $pm = User::factory()->pm()->create();
        $project = Project::factory()->active()->create(['key' => 'TMP', 'owner_id' => $pm->id]);
        BacklogItem::factory()->for($project)->create(['key' => 'TMP-1', 'title' => 'Visible item']);

        $this->actingAs($pm)
            ->get(route('projects.backlog.index', $project).'?type[]=a&search[]=a&status[]=a')
            ->assertOk()
            ->assertSee('Visible item');
    }

    public function test_create_and_update_reject_non_member_assignee(): void
    {
        $pm = User::factory()->pm()->create();
        $outsider = User::factory()->developer()->create();
        $project = Project::factory()->active()->create(['key' => 'TMP', 'owner_id' => $pm->id]);
        $project->users()->attach([$pm->id => ['project_role' => 'owner']]);

        $this->actingAs($pm)
            ->postJson(route('projects.backlog.store', $project), [
                'type' => BacklogItemType::Story->value,
                'title' => 'Story with invalid assignee',
                'priority' => BacklogItemPriority::Medium->value,
                'assignee_id' => $outsider->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('assignee_id');

        $item = BacklogItem::factory()->for($project)->create([
            'key' => 'TMP-1',
            'assignee_id' => $pm->id,
        ]);

        $this->actingAs($pm)
            ->putJson(route('projects.backlog.update', [$project, $item]), [
                'type' => $item->type->value,
                'title' => $item->title,
                'priority' => $item->priority->value,
                'assignee_id' => $outsider->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('assignee_id');

        $this->assertSame($pm->id, $item->fresh()->assignee_id);
    }

    public function test_block_and_unblock_tracks_reason_owner_and_working_days(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-09 10:00:00')); // Friday

        $pm = User::factory()->pm()->create();
        $dev = User::factory()->developer()->create();
        $project = Project::factory()->active()->create(['key' => 'TMP', 'owner_id' => $pm->id]);
        $project->users()->attach([$pm->id => ['project_role' => 'owner'], $dev->id => ['project_role' => 'member']]);
        $item = BacklogItem::factory()->for($project)->create(['key' => 'TMP-1']);

        $this->actingAs($dev)
            ->post(route('projects.backlog.block', [$project, $item]), [
                'blocked_reason' => 'Waiting on bank sandbox credentials',
                'blocked_owner_id' => $pm->id,
            ])
            ->assertRedirect();

        $item->refresh();
        $this->assertTrue($item->isBlocked());
        $this->assertSame('Waiting on bank sandbox credentials', $item->blocked_reason);
        $this->assertSame($pm->id, $item->blocked_owner_id);

        // Advance to Tuesday (Friday -> Monday = 1, Tuesday = 2 working days).
        Carbon::setTestNow(Carbon::parse('2026-01-13 10:00:00'));

        $this->actingAs($dev)
            ->get(route('projects.backlog.show', [$project, $item]))
            ->assertOk()
            ->assertSee('Waiting on bank sandbox credentials')
            ->assertSee('Blocked 2d');

        // Updating reason preserves original blocked_since.
        $originalSince = $item->blocked_since->toIso8601String();
        $this->actingAs($dev)
            ->post(route('projects.backlog.block', [$project, $item]), [
                'blocked_reason' => 'Updated reason',
                'blocked_owner_id' => $pm->id,
            ])
            ->assertRedirect();

        $this->assertSame($originalSince, $item->fresh()->blocked_since->toIso8601String());

        $this->actingAs($dev)
            ->delete(route('projects.backlog.unblock', [$project, $item]))
            ->assertRedirect();

        $this->assertFalse($item->fresh()->isBlocked());
        $this->assertNull($item->fresh()->blocked_reason);
        $this->assertNull($item->fresh()->blocked_owner_id);

        Carbon::setTestNow();
    }

    public function test_block_rejects_non_member_as_blocked_owner(): void
    {
        $pm = User::factory()->pm()->create();
        $dev = User::factory()->developer()->create();
        $outsider = User::factory()->developer()->create();
        $project = Project::factory()->active()->create(['key' => 'TMP', 'owner_id' => $pm->id]);
        $project->users()->attach([$pm->id => ['project_role' => 'owner'], $dev->id => ['project_role' => 'member']]);
        $item = BacklogItem::factory()->for($project)->create(['key' => 'TMP-1']);

        $this->actingAs($dev)
            ->postJson(route('projects.backlog.block', [$project, $item]), [
                'blocked_reason' => 'Waiting on external team',
                'blocked_owner_id' => $outsider->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('blocked_owner_id');

        $this->assertFalse($item->fresh()->isBlocked());
    }

    public function test_cannot_block_a_done_item(): void
    {
        $pm = User::factory()->pm()->create();
        $dev = User::factory()->developer()->create();
        $project = Project::factory()->active()->create(['key' => 'TMP', 'owner_id' => $pm->id]);
        $project->users()->attach([$pm->id => ['project_role' => 'owner'], $dev->id => ['project_role' => 'member']]);
        $item = BacklogItem::factory()->done()->for($project)->create(['key' => 'TMP-1']);

        $this->actingAs($dev)
            ->postJson(route('projects.backlog.block', [$project, $item]), [
                'blocked_reason' => 'Cannot block done item',
                'blocked_owner_id' => $pm->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');

        $this->assertFalse($item->fresh()->isBlocked());

        $this->actingAs($dev)
            ->get(route('projects.backlog.show', [$project, $item]))
            ->assertOk()
            ->assertDontSee('Mark Blocked');
    }

    public function test_backlog_index_uses_eager_loading_without_n_plus_one(): void
    {
        $pm = User::factory()->pm()->create();
        $dev = User::factory()->developer()->create();
        $project = Project::factory()->active()->create(['key' => 'TMP', 'owner_id' => $pm->id]);

        $service = app(BacklogItemService::class);
        $epic = $service->create($project, $pm, [
            'type' => BacklogItemType::Epic,
            'title' => 'Seeded Epic',
            'priority' => BacklogItemPriority::High,
        ]);

        for ($i = 0; $i < 3; $i++) {
            $service->create($project, $pm, [
                'type' => BacklogItemType::Story,
                'epic_id' => $epic->id,
                'title' => "Small item {$i}",
                'priority' => BacklogItemPriority::Medium,
                'assignee_id' => $dev->id,
            ]);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($pm)->get(route('projects.backlog.index', $project))->assertOk();
        $smallCount = count(DB::getQueryLog());

        for ($i = 0; $i < 10; $i++) {
            $service->create($project, $pm, [
                'type' => BacklogItemType::Task,
                'epic_id' => $epic->id,
                'title' => "Extra item {$i}",
                'priority' => BacklogItemPriority::Low,
                'assignee_id' => $dev->id,
            ]);
        }

        DB::flushQueryLog();
        $this->actingAs($pm)->get(route('projects.backlog.index', $project))->assertOk();
        $largeCount = count(DB::getQueryLog());

        $this->assertSame($smallCount, $largeCount);
    }

    public function test_scoped_binding_returns_404_for_item_from_another_project(): void
    {
        $pm = User::factory()->pm()->create();
        $projectA = Project::factory()->active()->create(['key' => 'AAA', 'owner_id' => $pm->id]);
        $projectB = Project::factory()->active()->create(['key' => 'BBB', 'owner_id' => $pm->id]);
        $itemInB = BacklogItem::factory()->for($projectB)->create(['key' => 'BBB-1']);

        $this->actingAs($pm)
            ->get(route('projects.backlog.show', [$projectA, $itemInB]))
            ->assertNotFound();
    }

    public function test_draft_project_rejects_non_todo_status_on_create_and_update_while_allowing_other_edits(): void
    {
        $pm = User::factory()->pm()->create();
        $project = Project::factory()->draft()->create(['key' => 'TMP', 'owner_id' => $pm->id]);
        $project->users()->attach([$pm->id => ['project_role' => 'owner']]);

        // Creating without status or with Todo succeeds and stays in To do.
        $this->actingAs($pm)
            ->post(route('projects.backlog.store', $project), [
                'type' => BacklogItemType::Story->value,
                'title' => 'Draft story',
                'priority' => BacklogItemPriority::Medium->value,
            ])
            ->assertRedirect(route('projects.backlog.index', $project));

        $item = BacklogItem::where('key', 'TMP-1')->firstOrFail();
        $this->assertSame(BacklogItemStatus::Todo, $item->status);

        // Creating with non-Todo status on a Draft project is rejected with 422.
        $this->actingAs($pm)
            ->postJson(route('projects.backlog.store', $project), [
                'type' => BacklogItemType::Task->value,
                'title' => 'Should not start in Done',
                'priority' => BacklogItemPriority::High->value,
                'status' => BacklogItemStatus::Done->value,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');

        $this->assertDatabaseMissing('backlog_items', [
            'project_id' => $project->id,
            'title' => 'Should not start in Done',
        ]);

        // Editing other fields while keeping Todo (or omitting status) succeeds.
        $this->actingAs($pm)
            ->put(route('projects.backlog.update', [$project, $item]), [
                'type' => BacklogItemType::Story->value,
                'title' => 'Updated draft story',
                'description' => 'Refined scope while in draft.',
                'story_points' => 3,
                'priority' => BacklogItemPriority::High->value,
                'status' => BacklogItemStatus::Todo->value,
            ])
            ->assertRedirect(route('projects.backlog.show', [$project, $item]));

        $item->refresh();
        $this->assertSame('Updated draft story', $item->title);
        $this->assertSame('Refined scope while in draft.', $item->description);
        $this->assertSame(3, $item->story_points);
        $this->assertSame(BacklogItemPriority::High, $item->priority);
        $this->assertSame(BacklogItemStatus::Todo, $item->status);

        // Editing status to Done on a Draft project is rejected with 422 and leaves item in To do.
        $historyCountBefore = ItemStatusHistory::where('backlog_item_id', $item->id)->count();

        $this->actingAs($pm)
            ->putJson(route('projects.backlog.update', [$project, $item]), [
                'type' => BacklogItemType::Story->value,
                'title' => 'Should not move to Done',
                'priority' => BacklogItemPriority::High->value,
                'status' => BacklogItemStatus::Done->value,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');

        $item->refresh();
        $this->assertSame(BacklogItemStatus::Todo, $item->status);
        $this->assertSame('Updated draft story', $item->title);
        $this->assertSame($historyCountBefore, ItemStatusHistory::where('backlog_item_id', $item->id)->count());

        // Service-level calls also enforce the Draft project rule.
        $service = app(BacklogItemService::class);

        try {
            $service->create($project, $pm, [
                'type' => BacklogItemType::Task,
                'title' => 'Direct service create',
                'priority' => BacklogItemPriority::Low,
                'status' => BacklogItemStatus::InProgress,
            ]);
            $this->fail('Expected ValidationException on draft create.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }

        try {
            $service->update($item, $pm, [
                'title' => 'Direct service update',
                'status' => BacklogItemStatus::Done,
            ]);
            $this->fail('Expected ValidationException on draft update.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }

        $this->assertSame(BacklogItemStatus::Todo, $item->fresh()->status);
        $this->assertSame('Updated draft story', $item->fresh()->title);
    }
}

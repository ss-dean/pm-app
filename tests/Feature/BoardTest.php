<?php

namespace Tests\Feature;

use App\Enums\BacklogItemPriority;
use App\Enums\BacklogItemStatus;
use App\Enums\BacklogItemType;
use App\Models\BacklogItem;
use App\Models\BoardColumn;
use App\Models\ItemStatusHistory;
use App\Models\Project;
use App\Models\User;
use App\Services\BacklogItemService;
use App\Services\BoardColumnService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BoardTest extends TestCase
{
    use RefreshDatabase;

    public function test_board_renders_four_columns_and_highlights_over_limit(): void
    {
        $pm = User::factory()->pm()->create();
        $project = Project::factory()->active()->create(['key' => 'TMP', 'owner_id' => $pm->id]);

        BoardColumn::factory()->for($project)->create([
            'status' => BacklogItemStatus::InProgress,
            'wip_limit' => 2,
        ]);

        BacklogItem::factory()->count(3)->inProgress()->for($project)->sequence(
            ['key' => 'TMP-1', 'position' => 0],
            ['key' => 'TMP-2', 'position' => 1],
            ['key' => 'TMP-3', 'position' => 2],
        )->create();

        $this->actingAs($pm)
            ->get(route('projects.board.index', $project))
            ->assertOk()
            ->assertSee('To do')
            ->assertSee('In progress')
            ->assertSee('Review')
            ->assertSee('Done')
            ->assertSee('3 / 2')
            ->assertSee('OVER LIMIT');
    }

    public function test_status_transitions_set_started_at_once_set_and_clear_done_at_and_increment_reopened_count(): void
    {
        $pm = User::factory()->pm()->create();
        $dev = User::factory()->developer()->create();
        $project = Project::factory()->active()->create(['key' => 'TMP', 'owner_id' => $pm->id]);
        $project->users()->attach([$pm->id => ['project_role' => 'owner'], $dev->id => ['project_role' => 'member']]);

        $service = app(BacklogItemService::class);
        $item = $service->create($project, $pm, [
            'type' => BacklogItemType::Story,
            'title' => 'Settlement export',
            'priority' => BacklogItemPriority::High,
        ]);

        $this->assertNull($item->started_at);
        $this->assertNull($item->done_at);
        $this->assertSame(0, $item->reopened_count);

        // 1. Move Todo -> In progress: sets started_at.
        Carbon::setTestNow(Carbon::parse('2026-01-05 10:00:00')); // Monday
        $firstStartedAt = now()->copy();

        $this->actingAs($dev)
            ->postJson(route('projects.board.move', $project), [
                'item_id' => $item->id,
                'status' => BacklogItemStatus::InProgress->value,
                'ordered_ids' => [$item->id],
                'note' => 'Starting work',
            ])
            ->assertOk()
            ->assertJsonPath('item.status', 'in_progress')
            ->assertJsonPath('item.reopened_count', 0);

        $item->refresh();
        $this->assertSame($firstStartedAt->toIso8601String(), $item->started_at->toIso8601String());

        // 2. Move In progress -> Done: sets done_at.
        Carbon::setTestNow(Carbon::parse('2026-01-07 15:00:00')); // Wednesday
        $this->actingAs($dev)
            ->postJson(route('projects.board.move', $project), [
                'item_id' => $item->id,
                'status' => BacklogItemStatus::Done->value,
                'ordered_ids' => [$item->id],
            ])
            ->assertOk()
            ->assertJsonPath('item.status', 'done')
            ->assertJsonPath('item.reopened_count', 0);

        $item->refresh();
        $this->assertNotNull($item->done_at);
        $this->assertSame($firstStartedAt->toIso8601String(), $item->started_at->toIso8601String());

        // 3. Move Done -> In progress: clears done_at, increments reopened_count, preserves original started_at.
        Carbon::setTestNow(Carbon::parse('2026-01-08 09:00:00')); // Thursday
        $this->actingAs($dev)
            ->postJson(route('projects.board.move', $project), [
                'item_id' => $item->id,
                'status' => BacklogItemStatus::InProgress->value,
                'ordered_ids' => [$item->id],
                'note' => 'Regression found',
            ])
            ->assertOk()
            ->assertJsonPath('item.status', 'in_progress')
            ->assertJsonPath('item.reopened_count', 1)
            ->assertJsonPath('item.done_at', null);

        $item->refresh();
        $this->assertNull($item->done_at);
        $this->assertSame(1, $item->reopened_count);
        $this->assertSame($firstStartedAt->toIso8601String(), $item->started_at->toIso8601String());

        // 4. Reordering within same column must NOT write a duplicate history row.
        $historyCountBefore = ItemStatusHistory::where('backlog_item_id', $item->id)->count();
        $this->actingAs($dev)
            ->postJson(route('projects.board.move', $project), [
                'item_id' => $item->id,
                'status' => BacklogItemStatus::InProgress->value,
                'ordered_ids' => [$item->id],
            ])
            ->assertOk();

        $this->assertSame($historyCountBefore, ItemStatusHistory::where('backlog_item_id', $item->id)->count());
        $this->assertSame(4, $historyCountBefore); // Created + 3 transitions.

        Carbon::setTestNow();
    }

    public function test_moving_card_within_column_persists_position_order(): void
    {
        $pm = User::factory()->pm()->create();
        $project = Project::factory()->active()->create(['key' => 'TMP', 'owner_id' => $pm->id]);

        $a = BacklogItem::factory()->inProgress()->for($project)->create(['key' => 'TMP-1', 'position' => 0]);
        $b = BacklogItem::factory()->inProgress()->for($project)->create(['key' => 'TMP-2', 'position' => 1]);
        $c = BacklogItem::factory()->inProgress()->for($project)->create(['key' => 'TMP-3', 'position' => 2]);

        $this->actingAs($pm)
            ->postJson(route('projects.board.move', $project), [
                'item_id' => $c->id,
                'status' => BacklogItemStatus::InProgress->value,
                'ordered_ids' => [$c->id, $a->id, $b->id],
            ])
            ->assertOk();

        $this->assertSame(0, $c->fresh()->position);
        $this->assertSame(1, $a->fresh()->position);
        $this->assertSame(2, $b->fresh()->position);
    }

    public function test_wip_limits_can_only_be_updated_by_admin_or_pm(): void
    {
        $admin = User::factory()->admin()->create();
        $pm = User::factory()->pm()->create();
        $po = User::factory()->po()->create();
        $dev = User::factory()->developer()->create();
        $project = Project::factory()->active()->create(['key' => 'TMP', 'owner_id' => $pm->id]);
        $project->users()->attach([
            $pm->id => ['project_role' => 'owner'],
            $po->id => ['project_role' => 'member'],
            $dev->id => ['project_role' => 'member'],
        ]);

        foreach ([$po, $dev] as $user) {
            $this->actingAs($user)
                ->put(route('projects.board.wip-limits.update', $project), [
                    'limits' => ['in_progress' => 1],
                ])
                ->assertForbidden();
        }

        $this->actingAs($pm)
            ->put(route('projects.board.wip-limits.update', $project), [
                'limits' => [
                    'todo' => 10,
                    'in_progress' => 2,
                    'review' => 1,
                    'done' => null,
                ],
            ])
            ->assertRedirect(route('projects.board.index', $project));

        $this->assertDatabaseHas('board_columns', [
            'project_id' => $project->id,
            'status' => 'in_progress',
            'wip_limit' => 2,
        ]);

        $this->actingAs($admin)
            ->putJson(route('projects.board.wip-limits.update', $project), [
                'limits' => ['in_progress' => 4],
            ])
            ->assertOk()
            ->assertJsonPath('limits.in_progress', 4);
    }

    public function test_draft_project_rejects_board_card_moves_with_422(): void
    {
        $pm = User::factory()->pm()->create();
        $project = Project::factory()->draft()->create(['key' => 'TMP', 'owner_id' => $pm->id]);
        $item = BacklogItem::factory()->todo()->for($project)->create(['key' => 'TMP-1']);

        $this->actingAs($pm)
            ->postJson(route('projects.board.move', $project), [
                'item_id' => $item->id,
                'status' => BacklogItemStatus::InProgress->value,
                'ordered_ids' => [$item->id],
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Project is a draft — activate the project to move cards.');

        $this->assertSame(BacklogItemStatus::Todo, $item->fresh()->status);
    }

    public function test_moving_into_over_limit_column_is_allowed_and_returns_over_limit_state(): void
    {
        $pm = User::factory()->pm()->create();
        $project = Project::factory()->active()->create(['key' => 'TMP', 'owner_id' => $pm->id]);

        BoardColumn::factory()->for($project)->create([
            'status' => BacklogItemStatus::InProgress,
            'wip_limit' => 1,
        ]);

        $existing = BacklogItem::factory()->inProgress()->for($project)->create(['key' => 'TMP-1']);
        $incoming = BacklogItem::factory()->todo()->for($project)->create(['key' => 'TMP-2']);

        $this->actingAs($pm)
            ->postJson(route('projects.board.move', $project), [
                'item_id' => $incoming->id,
                'status' => BacklogItemStatus::InProgress->value,
                'ordered_ids' => [$existing->id, $incoming->id],
            ])
            ->assertOk()
            ->assertJsonPath('columns.in_progress.count', 2)
            ->assertJsonPath('columns.in_progress.wip_limit', 1)
            ->assertJsonPath('columns.in_progress.wip_state', 'over_limit');
    }

    public function test_board_uses_eager_loading_without_n_plus_one(): void
    {
        $pm = User::factory()->pm()->create();
        $dev = User::factory()->developer()->create();
        $project = Project::factory()->active()->create(['key' => 'TMP', 'owner_id' => $pm->id]);
        $epic = BacklogItem::factory()->epic()->for($project)->create(['key' => 'TMP-1']);
        app(BoardColumnService::class)->ensureDefaultsFor($project);

        BacklogItem::factory()->count(3)->inProgress()->for($project)->sequence(
            ['key' => 'TMP-10', 'epic_id' => $epic->id, 'assignee_id' => $dev->id],
            ['key' => 'TMP-11', 'epic_id' => $epic->id, 'assignee_id' => $dev->id],
            ['key' => 'TMP-12', 'epic_id' => $epic->id, 'assignee_id' => $dev->id],
        )->create();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($pm)->get(route('projects.board.index', $project))->assertOk();
        $smallCount = count(DB::getQueryLog());

        for ($i = 0; $i < 10; $i++) {
            BacklogItem::factory()->story()->for($project)->create([
                'key' => 'TMP-'.(20 + $i),
                'epic_id' => $epic->id,
                'assignee_id' => $dev->id,
            ]);
        }

        DB::flushQueryLog();
        $this->actingAs($pm)->get(route('projects.board.index', $project))->assertOk();
        $largeCount = count(DB::getQueryLog());

        $this->assertSame($smallCount, $largeCount);
    }

    public function test_board_renders_mon_fri_age_and_blocked_pill_with_reason_owner_and_days(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-09 10:00:00')); // Friday

        $pm = User::factory()->pm()->create(['name' => 'Pat Manager']);
        $dev = User::factory()->developer()->create();
        $project = Project::factory()->active()->create(['key' => 'TMP', 'owner_id' => $pm->id]);
        $project->users()->attach([
            $pm->id => ['project_role' => 'owner'],
            $dev->id => ['project_role' => 'member'],
        ]);

        $item = app(BacklogItemService::class)->create($project, $pm, [
            'type' => BacklogItemType::Story,
            'title' => 'Verify board working-day metrics',
            'priority' => BacklogItemPriority::Medium,
        ]);

        $this->actingAs($dev)
            ->postJson(route('projects.board.move', $project), [
                'item_id' => $item->id,
                'status' => BacklogItemStatus::InProgress->value,
                'ordered_ids' => [$item->id],
            ])
            ->assertOk();

        // Advance to following Monday (Fri -> Mon = 1 Mon-Fri working day).
        Carbon::setTestNow(Carbon::parse('2026-01-12 10:00:00'));

        $this->actingAs($dev)
            ->get(route('projects.board.index', $project))
            ->assertOk()
            ->assertSee($item->key)
            ->assertSee('1d');

        // Block the item on Monday, then advance to Wednesday (2 working days blocked, 3 working days age).
        $this->actingAs($dev)
            ->post(route('projects.backlog.block', [$project, $item]), [
                'blocked_reason' => 'Waiting on API schema',
                'blocked_owner_id' => $pm->id,
            ])
            ->assertRedirect();

        Carbon::setTestNow(Carbon::parse('2026-01-14 10:00:00'));

        $this->actingAs($dev)
            ->get(route('projects.board.index', $project))
            ->assertOk()
            ->assertSee('3d')
            ->assertSee('Blocked 2d')
            ->assertSee('Waiting on API schema')
            ->assertSee('Owner: Pat Manager');

        Carbon::setTestNow();
    }

    public function test_moving_blocked_card_to_done_clears_block_fields(): void
    {
        $pm = User::factory()->pm()->create();
        $dev = User::factory()->developer()->create();
        $project = Project::factory()->active()->create(['key' => 'TMP', 'owner_id' => $pm->id]);
        $project->users()->attach([
            $pm->id => ['project_role' => 'owner'],
            $dev->id => ['project_role' => 'member'],
        ]);

        $item = BacklogItem::factory()->inProgress()->for($project)->create([
            'key' => 'TMP-1',
            'blocked_reason' => 'Waiting on API',
            'blocked_owner_id' => $pm->id,
            'blocked_since' => now()->subDay(),
        ]);

        $this->actingAs($dev)
            ->postJson(route('projects.board.move', $project), [
                'item_id' => $item->id,
                'status' => BacklogItemStatus::Done->value,
                'ordered_ids' => [$item->id],
            ])
            ->assertOk()
            ->assertJsonPath('item.status', 'done');

        $item->refresh();
        $this->assertSame(BacklogItemStatus::Done, $item->status);
        $this->assertFalse($item->isBlocked());
        $this->assertNull($item->blocked_reason);
        $this->assertNull($item->blocked_owner_id);
        $this->assertNull($item->blocked_since);
    }

    public function test_board_hides_block_button_on_done_cards(): void
    {
        $pm = User::factory()->pm()->create();
        $dev = User::factory()->developer()->create();
        $project = Project::factory()->active()->create(['key' => 'TMP', 'owner_id' => $pm->id]);
        $project->users()->attach([
            $pm->id => ['project_role' => 'owner'],
            $dev->id => ['project_role' => 'member'],
        ]);

        $todoItem = BacklogItem::factory()->todo()->for($project)->create(['key' => 'TMP-1']);
        $doneItem = BacklogItem::factory()->done()->for($project)->create(['key' => 'TMP-2']);

        $this->actingAs($dev)
            ->get(route('projects.board.index', $project))
            ->assertOk()
            ->assertSee('Mark '.$todoItem->key.' blocked')
            ->assertDontSee('Mark '.$doneItem->key.' blocked');
    }

    public function test_board_treats_non_string_filters_as_empty(): void
    {
        $pm = User::factory()->pm()->create();
        $project = Project::factory()->active()->create(['key' => 'TMP', 'owner_id' => $pm->id]);
        BacklogItem::factory()->todo()->for($project)->create(['key' => 'TMP-1', 'title' => 'Board card']);

        $this->actingAs($pm)
            ->get(route('projects.board.index', $project).'?type[]=a')
            ->assertOk()
            ->assertSee('Board card');
    }
}

<?php

namespace Database\Seeders;

use App\Enums\BacklogItemPriority;
use App\Enums\BacklogItemStatus;
use App\Enums\BacklogItemType;
use App\Models\ItemStatusHistory;
use App\Models\Project;
use App\Models\User;
use App\Services\BacklogItemService;
use App\Services\BoardColumnService;
use Illuminate\Database\Seeder;

class BacklogSeeder extends Seeder
{
    /**
     * Seed realistic demo backlog items and board columns for seeded projects.
     */
    public function run(): void
    {
        $project = Project::where('key', 'TMP')->first();

        if ($project === null || $project->backlogItems()->exists()) {
            return;
        }

        $pm = User::where('email', 'pm@example.com')->firstOrFail();
        $po = User::where('email', 'po@example.com')->firstOrFail();
        $dev = User::where('email', 'dev@example.com')->firstOrFail();
        $qa = User::where('email', 'qa@example.com')->firstOrFail();

        $project->users()->syncWithoutDetaching([
            $po->id => ['project_role' => 'member'],
        ]);

        $columnService = app(BoardColumnService::class);
        $itemService = app(BacklogItemService::class);

        $columnService->updateWipLimits($project, [
            BacklogItemStatus::Todo->value => null,
            BacklogItemStatus::InProgress->value => 2,
            BacklogItemStatus::Review->value => 2,
            BacklogItemStatus::Done->value => null,
        ]);

        $epicAuth = $itemService->create($project, $pm, [
            'type' => BacklogItemType::Epic,
            'title' => 'PSD2 Partner Onboarding & Auth',
            'description' => 'Deliver OAuth2/mTLS authentication and partner credential rotation for treasury banks.',
            'priority' => BacklogItemPriority::High,
            'assignee_id' => $po->id,
            'status' => BacklogItemStatus::Todo,
        ]);

        $epicSettlement = $itemService->create($project, $pm, [
            'type' => BacklogItemType::Epic,
            'title' => 'Settlement Reconciliation Engine',
            'description' => 'Automate daily settlement ledger matching and exception export workflows.',
            'priority' => BacklogItemPriority::Critical,
            'assignee_id' => $pm->id,
            'status' => BacklogItemStatus::Todo,
        ]);

        $storyTodo = $itemService->create($project, $po, [
            'type' => BacklogItemType::Story,
            'epic_id' => $epicAuth->id,
            'title' => 'Partner API key rotation portal',
            'description' => 'Allow treasury admins to issue and revoke secondary API keys with overlap window.',
            'acceptance_criteria' => "- Secondary key stays active during 24h overlap\n- Old key revocation logged with actor ID",
            'story_points' => 5,
            'priority' => BacklogItemPriority::Medium,
            'assignee_id' => $dev->id,
            'status' => BacklogItemStatus::Todo,
        ]);
        $storyTodo->update(['column_entered_at' => now()->subWeekdays(2)]);

        $taskInProgress1 = $itemService->create($project, $pm, [
            'type' => BacklogItemType::Task,
            'epic_id' => $epicAuth->id,
            'title' => 'Configure mTLS client certificate middleware',
            'description' => 'Validate partner leaf certificate fingerprint against active registry entries.',
            'story_points' => 3,
            'priority' => BacklogItemPriority::High,
            'assignee_id' => $dev->id,
            'status' => BacklogItemStatus::Todo,
        ]);
        $itemService->transitionStatus($taskInProgress1, BacklogItemStatus::InProgress, $dev, 'Started middleware setup');
        $taskInProgress1->update([
            'column_entered_at' => now()->subWeekdays(4),
            'started_at' => now()->subWeekdays(4),
        ]);

        $storyInProgress2 = $itemService->create($project, $po, [
            'type' => BacklogItemType::Story,
            'epic_id' => $epicSettlement->id,
            'title' => 'Parse ISO 20022 camt.053 statements',
            'description' => 'Ingest nightly bank statement XML files and persist normalized ledger lines.',
            'acceptance_criteria' => "- Reject malformed XML with error report\n- Idempotent re-import by message ID",
            'story_points' => 8,
            'priority' => BacklogItemPriority::Critical,
            'assignee_id' => $dev->id,
            'status' => BacklogItemStatus::Todo,
        ]);
        $itemService->transitionStatus($storyInProgress2, BacklogItemStatus::InProgress, $dev, 'Picked up parser');
        $itemService->block($storyInProgress2, 'Waiting on sample camt.053 files from partner bank', $pm->id);
        $storyInProgress2->update([
            'column_entered_at' => now()->subWeekdays(5),
            'started_at' => now()->subWeekdays(5),
            'blocked_since' => now()->subWeekdays(4),
        ]);

        // Third card in In progress intentionally exceeds WIP limit of 2.
        $bugInProgress3 = $itemService->create($project, $qa, [
            'type' => BacklogItemType::Bug,
            'epic_id' => $epicSettlement->id,
            'title' => 'Rounding drift on multi-currency fee split',
            'description' => 'EUR-to-USD fee rounding differs by 0.01 between preview and settlement posting.',
            'story_points' => 2,
            'priority' => BacklogItemPriority::High,
            'assignee_id' => $dev->id,
            'status' => BacklogItemStatus::Todo,
        ]);
        $itemService->transitionStatus($bugInProgress3, BacklogItemStatus::InProgress, $dev, 'Investigating decimal precision');
        $bugInProgress3->update([
            'column_entered_at' => now()->subWeekdays(1),
            'started_at' => now()->subWeekdays(1),
        ]);

        // Reopened card currently in Review.
        $storyReview = $itemService->create($project, $po, [
            'type' => BacklogItemType::Story,
            'epic_id' => $epicSettlement->id,
            'title' => 'Daily exception CSV export',
            'description' => 'Export unmatched settlement rows grouped by counterparty bank.',
            'story_points' => 3,
            'priority' => BacklogItemPriority::Medium,
            'assignee_id' => $qa->id,
            'status' => BacklogItemStatus::Todo,
        ]);
        $itemService->transitionStatus($storyReview, BacklogItemStatus::InProgress, $dev, 'Implementation started');
        $itemService->transitionStatus($storyReview, BacklogItemStatus::Done, $qa, 'Initial QA pass');
        $itemService->transitionStatus($storyReview, BacklogItemStatus::Review, $qa, 'Reopened: UTF-8 BOM missing for Excel');
        $storyReview->update([
            'column_entered_at' => now()->subWeekdays(2),
            'started_at' => now()->subWeekdays(6),
        ]);

        // Completed item.
        $taskDone = $itemService->create($project, $pm, [
            'type' => BacklogItemType::Task,
            'epic_id' => $epicAuth->id,
            'title' => 'Draft security architecture checklist',
            'description' => 'Document token lifetimes, audit log retention, and incident contacts.',
            'story_points' => 2,
            'priority' => BacklogItemPriority::Low,
            'assignee_id' => $pm->id,
            'status' => BacklogItemStatus::Todo,
        ]);
        $itemService->transitionStatus($taskDone, BacklogItemStatus::InProgress, $pm);
        $itemService->transitionStatus($taskDone, BacklogItemStatus::Review, $pm);
        $itemService->transitionStatus($taskDone, BacklogItemStatus::Done, $pm, 'Approved by steering committee');
        $taskDone->update([
            'column_entered_at' => now()->subWeekdays(3),
            'started_at' => now()->subWeekdays(7),
            'done_at' => now()->subWeekdays(3),
        ]);

        // Align historical timestamps on the reopened story for clean timeline display.
        $histories = ItemStatusHistory::where('backlog_item_id', $storyReview->id)
            ->orderBy('id')
            ->get();
        if ($histories->count() === 4) {
            $histories[0]->update(['changed_at' => now()->subWeekdays(8)]);
            $histories[1]->update(['changed_at' => now()->subWeekdays(6)]);
            $histories[2]->update(['changed_at' => now()->subWeekdays(4)]);
            $histories[3]->update(['changed_at' => now()->subWeekdays(2)]);
        }
    }
}

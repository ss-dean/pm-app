<?php

namespace App\Services;

use App\Enums\BacklogItemPriority;
use App\Enums\BacklogItemStatus;
use App\Enums\BacklogItemType;
use App\Models\BacklogItem;
use App\Models\ItemStatusHistory;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BacklogItemService
{
    public function __construct(public BacklogItemKeyGenerator $keyGenerator) {}

    /**
     * Create a new backlog item with an atomic key, next position, and initial history entry.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(Project $project, User $actor, array $data): BacklogItem
    {
        return DB::transaction(function () use ($project, $actor, $data): BacklogItem {
            $type = $data['type'] instanceof BacklogItemType
                ? $data['type']
                : BacklogItemType::from((string) $data['type']);

            $status = isset($data['status']) && $data['status'] !== ''
                ? ($data['status'] instanceof BacklogItemStatus
                    ? $data['status']
                    : BacklogItemStatus::from((string) $data['status']))
                : BacklogItemStatus::Todo;

            if ($project->isDraft() && $status !== BacklogItemStatus::Todo) {
                throw ValidationException::withMessages([
                    'status' => ['Project is a draft — activate the project to move cards.'],
                ]);
            }

            $priority = isset($data['priority']) && $data['priority'] !== ''
                ? ($data['priority'] instanceof BacklogItemPriority
                    ? $data['priority']
                    : BacklogItemPriority::from((string) $data['priority']))
                : BacklogItemPriority::Medium;

            $maxPosition = $project->backlogItems()->max('position');
            $position = $maxPosition === null ? 0 : ((int) $maxPosition + 1);
            $now = now();

            $item = BacklogItem::create([
                'project_id' => $project->id,
                'epic_id' => $type === BacklogItemType::Epic ? null : ($data['epic_id'] ?? null),
                'key' => $this->keyGenerator->nextFor($project),
                'type' => $type,
                'title' => (string) $data['title'],
                'description' => $data['description'] ?? null,
                'acceptance_criteria' => $data['acceptance_criteria'] ?? null,
                'story_points' => isset($data['story_points']) && $data['story_points'] !== ''
                    ? (int) $data['story_points']
                    : null,
                'priority' => $priority,
                'assignee_id' => $data['assignee_id'] ?? null,
                'status' => $status,
                'position' => $position,
                'column_entered_at' => $now,
                'started_at' => $status === BacklogItemStatus::InProgress ? $now : null,
                'done_at' => $status === BacklogItemStatus::Done ? $now : null,
                'reopened_count' => 0,
            ]);

            ItemStatusHistory::create([
                'backlog_item_id' => $item->id,
                'from_status' => null,
                'to_status' => $status,
                'changed_by' => $actor->id,
                'note' => 'Item created',
                'changed_at' => $now,
            ]);

            return $item;
        });
    }

    /**
     * Update a backlog item's fields and delegate status transitions to transitionStatus().
     *
     * @param  array<string, mixed>  $data
     */
    public function update(BacklogItem $item, User $actor, array $data): BacklogItem
    {
        return DB::transaction(function () use ($item, $actor, $data): BacklogItem {
            $type = array_key_exists('type', $data)
                ? ($data['type'] instanceof BacklogItemType
                    ? $data['type']
                    : BacklogItemType::from((string) $data['type']))
                : $item->type;

            $priority = array_key_exists('priority', $data)
                ? ($data['priority'] instanceof BacklogItemPriority
                    ? $data['priority']
                    : BacklogItemPriority::from((string) $data['priority']))
                : $item->priority;

            $epicId = $type === BacklogItemType::Epic
                ? null
                : (array_key_exists('epic_id', $data) ? ($data['epic_id'] ?: null) : $item->epic_id);

            $item->fill([
                'type' => $type,
                'epic_id' => $epicId,
                'title' => array_key_exists('title', $data) ? (string) $data['title'] : $item->title,
                'description' => array_key_exists('description', $data) ? $data['description'] : $item->description,
                'acceptance_criteria' => array_key_exists('acceptance_criteria', $data)
                    ? $data['acceptance_criteria']
                    : $item->acceptance_criteria,
                'story_points' => array_key_exists('story_points', $data)
                    ? (($data['story_points'] === null || $data['story_points'] === '') ? null : (int) $data['story_points'])
                    : $item->story_points,
                'priority' => $priority,
                'assignee_id' => array_key_exists('assignee_id', $data) ? ($data['assignee_id'] ?: null) : $item->assignee_id,
            ]);

            $item->save();

            if (array_key_exists('status', $data) && $data['status'] !== null && $data['status'] !== '') {
                $targetStatus = $data['status'] instanceof BacklogItemStatus
                    ? $data['status']
                    : BacklogItemStatus::from((string) $data['status']);

                $this->transitionStatus(
                    item: $item,
                    toStatus: $targetStatus,
                    actor: $actor,
                    note: $data['status_note'] ?? null,
                );
            }

            return $item->refresh();
        });
    }

    /**
     * Apply status transition rules and persist move history.
     *
     * Rules:
     * - First move to In progress sets started_at (never overwritten).
     * - Move to Done sets done_at.
     * - Move out of Done clears done_at and increments reopened_count.
     */
    public function transitionStatus(
        BacklogItem $item,
        BacklogItemStatus $toStatus,
        User $actor,
        ?string $note = null,
    ): BacklogItem {
        return DB::transaction(function () use ($item, $toStatus, $actor, $note): BacklogItem {
            $locked = BacklogItem::query()
                ->with('project')
                ->whereKey($item->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->project->isDraft() && $toStatus !== BacklogItemStatus::Todo) {
                throw ValidationException::withMessages([
                    'status' => ['Project is a draft — activate the project to move cards.'],
                ]);
            }

            $fromStatus = $locked->status;

            if ($fromStatus === $toStatus) {
                return $locked;
            }

            $now = now();
            $locked->status = $toStatus;
            $locked->column_entered_at = $now;

            if ($toStatus === BacklogItemStatus::InProgress && $locked->started_at === null) {
                $locked->started_at = $now;
            }

            if ($toStatus === BacklogItemStatus::Done) {
                $locked->done_at = $now;
                $locked->blocked_reason = null;
                $locked->blocked_owner_id = null;
                $locked->blocked_since = null;
            } elseif ($fromStatus === BacklogItemStatus::Done) {
                $locked->done_at = null;
                $locked->reopened_count += 1;
            }

            $locked->save();

            ItemStatusHistory::create([
                'backlog_item_id' => $locked->id,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'changed_by' => $actor->id,
                'note' => $note !== null && trim($note) !== '' ? trim($note) : null,
                'changed_at' => $now,
            ]);

            $item->setRawAttributes($locked->getAttributes(), true);

            return $locked;
        });
    }

    /**
     * Persist backlog sort order for a project.
     *
     * @param  list<int>  $orderedIds
     */
    public function reorderBacklog(Project $project, array $orderedIds): void
    {
        DB::transaction(function () use ($project, $orderedIds): void {
            $orderedIds = array_values(array_map('intval', $orderedIds));

            if ($orderedIds === []) {
                return;
            }

            $targetItems = $project->backlogItems()
                ->whereIn('id', $orderedIds)
                ->orderBy('position')
                ->orderBy('id')
                ->get(['id', 'position']);

            if ($targetItems->isEmpty()) {
                return;
            }

            $slots = $targetItems->pluck('position')->values()->all();
            $validIdSet = $targetItems->pluck('id')->flip();
            $filteredOrderedIds = array_values(array_filter(
                $orderedIds,
                fn (int $id): bool => $validIdSet->has($id),
            ));

            foreach ($filteredOrderedIds as $index => $itemId) {
                $project->backlogItems()
                    ->whereKey($itemId)
                    ->update(['position' => $slots[$index]]);
            }
        });
    }

    /**
     * Move a card on the board (possibly changing status) and persist target column ordering.
     *
     * @param  list<int>  $targetOrderIds
     */
    public function moveBoardCard(
        Project $project,
        BacklogItem $item,
        BacklogItemStatus $targetStatus,
        array $targetOrderIds,
        User $actor,
        ?string $note = null,
    ): BacklogItem {
        return DB::transaction(function () use ($project, $item, $targetStatus, $targetOrderIds, $actor, $note): BacklogItem {
            $updatedItem = $this->transitionStatus(
                item: $item,
                toStatus: $targetStatus,
                actor: $actor,
                note: $note,
            );

            $orderedIds = array_values(array_map('intval', $targetOrderIds));

            if ($orderedIds === []) {
                $orderedIds = [$updatedItem->id];
            } elseif (! in_array($updatedItem->id, $orderedIds, true)) {
                $orderedIds[] = $updatedItem->id;
            }

            $position = 0;

            foreach ($orderedIds as $id) {
                $updated = $project->backlogItems()
                    ->whereKey($id)
                    ->where('status', $targetStatus->value)
                    ->update(['position' => $position]);

                if ($updated > 0) {
                    $position++;
                }
            }

            $remainingIds = $project->backlogItems()
                ->where('status', $targetStatus->value)
                ->whereNotIn('id', $orderedIds)
                ->orderBy('position')
                ->orderBy('id')
                ->pluck('id');

            foreach ($remainingIds as $remainingId) {
                $project->backlogItems()
                    ->whereKey($remainingId)
                    ->update(['position' => $position]);

                $position++;
            }

            return $updatedItem->refresh();
        });
    }

    /**
     * Mark a backlog item as blocked, preserving blocked_since if already blocked.
     */
    public function block(BacklogItem $item, string $reason, int $ownerId): BacklogItem
    {
        if ($item->status === BacklogItemStatus::Done) {
            throw ValidationException::withMessages([
                'status' => ['Done items cannot be blocked.'],
            ]);
        }

        $item->blocked_reason = trim($reason);
        $item->blocked_owner_id = $ownerId;
        $item->blocked_since = $item->blocked_since ?? now();
        $item->save();

        return $item;
    }

    /**
     * Clear blocked state from a backlog item.
     */
    public function unblock(BacklogItem $item): BacklogItem
    {
        $item->blocked_reason = null;
        $item->blocked_owner_id = null;
        $item->blocked_since = null;
        $item->save();

        return $item;
    }
}

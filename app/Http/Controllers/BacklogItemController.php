<?php

namespace App\Http\Controllers;

use App\Enums\BacklogItemPriority;
use App\Enums\BacklogItemStatus;
use App\Enums\BacklogItemType;
use App\Http\Requests\BlockBacklogItemRequest;
use App\Http\Requests\ReorderBacklogItemsRequest;
use App\Http\Requests\StoreBacklogItemRequest;
use App\Http\Requests\UpdateBacklogItemRequest;
use App\Models\BacklogItem;
use App\Models\Project;
use App\Services\BacklogItemService;
use App\Services\WorkingDayCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BacklogItemController extends Controller
{
    public function __construct(
        public BacklogItemService $itemService,
        public WorkingDayCalculator $workingDayCalculator,
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('viewAny', [BacklogItem::class, $project]);

        $stringFilter = static function (string $key) use ($request): string {
            $value = $request->query($key);

            return is_string($value) ? $value : '';
        };

        $filters = [
            'type' => $stringFilter('type'),
            'status' => $stringFilter('status'),
            'priority' => $stringFilter('priority'),
            'epic_id' => $stringFilter('epic_id'),
            'assignee_id' => $stringFilter('assignee_id'),
            'search' => trim($stringFilter('search')),
        ];

        $query = $project->backlogItems()
            ->with(['epic:id,key,title', 'assignee:id,name', 'blockedOwner:id,name'])
            ->withCount('children')
            ->orderBy('position')
            ->orderBy('id');

        if ($filters['type'] !== '') {
            $query->where('type', $filters['type']);
        }

        if ($filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        if ($filters['priority'] !== '') {
            $query->where('priority', $filters['priority']);
        }

        if ($filters['epic_id'] !== '') {
            $query->where('epic_id', (int) $filters['epic_id']);
        }

        if ($filters['assignee_id'] !== '') {
            if ($filters['assignee_id'] === 'unassigned') {
                $query->whereNull('assignee_id');
            } else {
                $query->where('assignee_id', (int) $filters['assignee_id']);
            }
        }

        if ($filters['search'] !== '') {
            $term = '%'.$filters['search'].'%';
            $query->where(function ($subQuery) use ($term): void {
                $subQuery->where('key', 'like', $term)
                    ->orWhere('title', 'like', $term);
            });
        }

        $items = $query->get();

        $epics = $project->backlogItems()
            ->where('type', BacklogItemType::Epic->value)
            ->orderBy('position')
            ->orderBy('id')
            ->get(['id', 'key', 'title']);

        $members = $project->users()
            ->orderBy('name')
            ->get(['users.id', 'users.name', 'users.role']);

        $metrics = $items->mapWithKeys(fn (BacklogItem $item): array => [
            $item->id => [
                'age_days' => $this->workingDayCalculator->cardAgeInWorkingDays($item),
                'blocked_days' => $this->workingDayCalculator->daysBlockedInWorkingDays($item),
            ],
        ]);

        return view('backlog.index', [
            'project' => $project,
            'items' => $items,
            'epics' => $epics,
            'members' => $members,
            'filters' => $filters,
            'hasActiveFilters' => collect($filters)->contains(fn (string $value): bool => $value !== ''),
            'metrics' => $metrics,
            'types' => BacklogItemType::cases(),
            'statuses' => BacklogItemStatus::boardOrder(),
            'priorities' => BacklogItemPriority::cases(),
        ]);
    }

    public function store(StoreBacklogItemRequest $request, Project $project): RedirectResponse
    {
        $item = $this->itemService->create(
            project: $project,
            actor: $request->user(),
            data: $request->validated(),
        );

        return redirect()
            ->route('projects.backlog.index', $project)
            ->with('status', "{$item->key} created.");
    }

    public function show(Project $project, BacklogItem $backlogItem): View
    {
        Gate::authorize('view', $backlogItem);

        $backlogItem->load([
            'epic:id,key,title',
            'children.assignee:id,name',
            'assignee:id,name',
            'blockedOwner:id,name',
            'statusHistories.changedBy:id,name',
        ]);

        $epics = $project->backlogItems()
            ->where('type', BacklogItemType::Epic->value)
            ->whereKeyNot($backlogItem->id)
            ->orderBy('position')
            ->orderBy('id')
            ->get(['id', 'key', 'title']);

        $members = $project->users()
            ->orderBy('name')
            ->get(['users.id', 'users.name', 'users.role']);

        return view('backlog.show', [
            'project' => $project,
            'item' => $backlogItem,
            'epics' => $epics,
            'members' => $members,
            'ageDays' => $this->workingDayCalculator->cardAgeInWorkingDays($backlogItem),
            'blockedDays' => $this->workingDayCalculator->daysBlockedInWorkingDays($backlogItem),
            'types' => BacklogItemType::cases(),
            'statuses' => BacklogItemStatus::boardOrder(),
            'priorities' => BacklogItemPriority::cases(),
        ]);
    }

    public function update(UpdateBacklogItemRequest $request, Project $project, BacklogItem $backlogItem): RedirectResponse
    {
        $this->itemService->update(
            item: $backlogItem,
            actor: $request->user(),
            data: $request->validated(),
        );

        return redirect()
            ->route('projects.backlog.show', [$project, $backlogItem])
            ->with('status', "{$backlogItem->key} updated.");
    }

    public function destroy(Project $project, BacklogItem $backlogItem): RedirectResponse
    {
        Gate::authorize('delete', $backlogItem);

        $key = $backlogItem->key;
        $backlogItem->delete();

        return redirect()
            ->route('projects.backlog.index', $project)
            ->with('status', "{$key} deleted.");
    }

    public function reorder(ReorderBacklogItemsRequest $request, Project $project): JsonResponse
    {
        $this->itemService->reorderBacklog(
            project: $project,
            orderedIds: $request->validated('ordered_ids'),
        );

        return response()->json([
            'status' => 'ok',
        ]);
    }

    public function block(BlockBacklogItemRequest $request, Project $project, BacklogItem $backlogItem): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();

        $this->itemService->block(
            item: $backlogItem,
            reason: $validated['blocked_reason'],
            ownerId: (int) $validated['blocked_owner_id'],
        );

        $backlogItem->load('blockedOwner:id,name');

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'blocked_reason' => $backlogItem->blocked_reason,
                'blocked_owner' => $backlogItem->blockedOwner?->name,
                'blocked_days' => $this->workingDayCalculator->daysBlockedInWorkingDays($backlogItem),
            ]);
        }

        return back()->with('status', "{$backlogItem->key} marked as blocked.");
    }

    public function unblock(Request $request, Project $project, BacklogItem $backlogItem): RedirectResponse|JsonResponse
    {
        Gate::authorize('unblock', $backlogItem);

        $this->itemService->unblock($backlogItem);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
            ]);
        }

        return back()->with('status', "{$backlogItem->key} unblocked.");
    }
}

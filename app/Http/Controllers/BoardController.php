<?php

namespace App\Http\Controllers;

use App\Enums\BacklogItemStatus;
use App\Enums\BacklogItemType;
use App\Http\Requests\MoveBoardCardRequest;
use App\Http\Requests\UpdateWipLimitsRequest;
use App\Models\BacklogItem;
use App\Models\Project;
use App\Services\BacklogItemService;
use App\Services\BoardColumnService;
use App\Services\WorkingDayCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BoardController extends Controller
{
    public function __construct(
        public BacklogItemService $itemService,
        public BoardColumnService $columnService,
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
            'assignee_id' => $stringFilter('assignee_id'),
            'blocked' => $request->boolean('blocked'),
        ];

        $columns = $this->columnService->ensureDefaultsFor($project);

        $allItems = $project->backlogItems()
            ->with(['epic:id,key,title', 'assignee:id,name', 'blockedOwner:id,name'])
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        $allItemsByStatus = $allItems->groupBy(fn (BacklogItem $item): string => $item->status->value);
        $columnSummaries = $this->columnService->summarize($columns, $allItemsByStatus);

        $filteredItems = $allItems->filter(function (BacklogItem $item) use ($filters): bool {
            if ($filters['type'] !== '' && $item->type->value !== $filters['type']) {
                return false;
            }

            if ($filters['assignee_id'] !== '') {
                if ($filters['assignee_id'] === 'unassigned') {
                    if ($item->assignee_id !== null) {
                        return false;
                    }
                } elseif ((int) $item->assignee_id !== (int) $filters['assignee_id']) {
                    return false;
                }
            }

            if ($filters['blocked'] && ! $item->isBlocked()) {
                return false;
            }

            return true;
        });

        $cardsByStatus = $filteredItems->groupBy(fn (BacklogItem $item): string => $item->status->value);

        $metrics = $allItems->mapWithKeys(fn (BacklogItem $item): array => [
            $item->id => [
                'age_days' => $this->workingDayCalculator->cardAgeInWorkingDays($item),
                'blocked_days' => $this->workingDayCalculator->daysBlockedInWorkingDays($item),
            ],
        ]);

        $members = $project->users()
            ->orderBy('name')
            ->get(['users.id', 'users.name', 'users.role']);

        return view('board.index', [
            'project' => $project,
            'columns' => $columns,
            'columnSummaries' => $columnSummaries,
            'cardsByStatus' => $cardsByStatus,
            'metrics' => $metrics,
            'members' => $members,
            'filters' => $filters,
            'types' => BacklogItemType::cases(),
            'statuses' => BacklogItemStatus::boardOrder(),
        ]);
    }

    public function move(MoveBoardCardRequest $request, Project $project): JsonResponse
    {
        if ($project->isDraft()) {
            return response()->json([
                'message' => 'Project is a draft — activate the project to move cards.',
            ], 422);
        }

        $validated = $request->validated();

        /** @var BacklogItem $item */
        $item = $project->backlogItems()->findOrFail((int) $validated['item_id']);
        $targetStatus = BacklogItemStatus::from($validated['status']);

        $updated = $this->itemService->moveBoardCard(
            project: $project,
            item: $item,
            targetStatus: $targetStatus,
            targetOrderIds: $validated['ordered_ids'] ?? [],
            actor: $request->user(),
            note: $validated['note'] ?? null,
        );

        $columns = $this->columnService->ensureDefaultsFor($project);
        $itemsByStatus = $project->backlogItems()
            ->get(['id', 'status'])
            ->groupBy(fn (BacklogItem $row): string => $row->status->value);

        return response()->json([
            'status' => 'ok',
            'item' => [
                'id' => $updated->id,
                'key' => $updated->key,
                'status' => $updated->status->value,
                'status_label' => $updated->status->label(),
                'position' => $updated->position,
                'age_days' => $this->workingDayCalculator->cardAgeInWorkingDays($updated),
                'reopened_count' => $updated->reopened_count,
                'started_at' => $updated->started_at?->toIso8601String(),
                'done_at' => $updated->done_at?->toIso8601String(),
                'column_entered_at' => $updated->column_entered_at?->toIso8601String(),
            ],
            'columns' => $this->columnService->summarize($columns, $itemsByStatus),
        ]);
    }

    public function updateWipLimits(UpdateWipLimitsRequest $request, Project $project): RedirectResponse|JsonResponse
    {
        $columns = $this->columnService->updateWipLimits($project, $request->validated('limits'));

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'limits' => $columns->mapWithKeys(fn ($column): array => [
                    $column->status->value => $column->wip_limit,
                ]),
            ]);
        }

        return redirect()
            ->route('projects.board.index', $project)
            ->with('status', 'WIP limits updated.');
    }
}

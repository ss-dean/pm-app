<?php

namespace App\Services;

use App\Enums\BacklogItemStatus;
use App\Models\BoardColumn;
use App\Models\Project;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BoardColumnService
{
    /**
     * Ensure all four default board columns exist for the given project and return them in board order.
     *
     * @return Collection<int, BoardColumn>
     */
    public function ensureDefaultsFor(Project $project): Collection
    {
        $existing = $project->boardColumns()->get()->keyBy(
            fn (BoardColumn $column): string => $column->status->value,
        );

        foreach (BacklogItemStatus::boardOrder() as $status) {
            if (! $existing->has($status->value)) {
                $created = BoardColumn::create([
                    'project_id' => $project->id,
                    'status' => $status,
                    'wip_limit' => $status->defaultWipLimit(),
                ]);

                $existing->put($status->value, $created);
            }
        }

        return collect(BacklogItemStatus::boardOrder())
            ->map(fn (BacklogItemStatus $status): BoardColumn => $existing->get($status->value))
            ->values();
    }

    /**
     * Update WIP limits for the project's board columns.
     *
     * @param  array<string, int|null>  $limits
     * @return Collection<int, BoardColumn>
     */
    public function updateWipLimits(Project $project, array $limits): Collection
    {
        return DB::transaction(function () use ($project, $limits): Collection {
            $columns = $this->ensureDefaultsFor($project);

            foreach ($columns as $column) {
                $key = $column->status->value;

                if (array_key_exists($key, $limits)) {
                    $value = $limits[$key];
                    $column->wip_limit = ($value === null || $value === '') ? null : (int) $value;
                    $column->save();
                }
            }

            return $columns;
        });
    }

    /**
     * Summarize card counts and WIP states for each board column.
     *
     * @param  Collection<int, BoardColumn>  $columns
     * @param  Collection<string, Collection<int, mixed>>  $itemsByStatus
     * @return array<string, array{status: string, label: string, count: int, wip_limit: int|null, wip_state: string}>
     */
    public function summarize(Collection $columns, Collection $itemsByStatus): array
    {
        $summary = [];

        foreach ($columns as $column) {
            $statusValue = $column->status->value;
            $count = $itemsByStatus->get($statusValue)?->count() ?? 0;

            $summary[$statusValue] = [
                'status' => $statusValue,
                'label' => $column->status->label(),
                'count' => $count,
                'wip_limit' => $column->wip_limit,
                'wip_state' => $column->wipState($count),
            ];
        }

        return $summary;
    }
}

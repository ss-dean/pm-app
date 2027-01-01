<?php

namespace App\Services;

use App\Models\Project;
use Illuminate\Support\Facades\DB;

class BacklogItemKeyGenerator
{
    /**
     * Atomically allocate the next unique key (e.g. TMP-1, TMP-2) for a project.
     */
    public function nextFor(Project $project): string
    {
        return DB::transaction(function () use ($project): string {
            $locked = Project::query()
                ->whereKey($project->id)
                ->lockForUpdate()
                ->firstOrFail();

            $nextSequence = $locked->item_sequence + 1;
            $locked->item_sequence = $nextSequence;
            $locked->save();

            $project->item_sequence = $nextSequence;

            return sprintf('%s-%d', $locked->key, $nextSequence);
        });
    }
}

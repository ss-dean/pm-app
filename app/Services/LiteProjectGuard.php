<?php

namespace App\Services;

use App\Models\Project;
use Illuminate\Http\Response;

class LiteProjectGuard
{
    public function isLite(Project $project): bool
    {
        return $project->isLite();
    }

    public function sprintsHiddenResponse(Project $project): Response
    {
        return response()->view('sprints.lite-disabled', [
            'project' => $project,
        ], 200);
    }
}

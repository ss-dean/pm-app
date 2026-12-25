<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\LiteProjectGuard;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SprintController extends Controller
{
    public function index(Project $project, LiteProjectGuard $guard): View|Response
    {
        Gate::authorize('view', $project);

        if ($guard->isLite($project)) {
            return $guard->sprintsHiddenResponse($project);
        }

        return view('sprints.index', [
            'project' => $project,
        ]);
    }
}

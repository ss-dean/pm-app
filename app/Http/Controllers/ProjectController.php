<?php

namespace App\Http\Controllers;

use App\Enums\Criticality;
use App\Enums\Profile;
use App\Enums\ProjectStatus;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\SuggestProfileRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Models\Project;
use App\Services\ProjectProfileSuggester;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function __construct(public ProjectProfileSuggester $suggester) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Project::class);

        $projects = Project::visibleTo($request->user())
            ->with('owner')
            ->latest()
            ->get();

        return view('projects.index', [
            'projects' => $projects,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Project::class);

        $suggestion = $this->suggester->suggest(
            teamSize: 5,
            durationWeeks: 6,
            externalCustomer: false,
            hasSignedContract: false,
            criticality: Criticality::Low,
        );

        return view('projects.create', [
            'suggestion' => $suggestion,
        ]);
    }

    public function suggestProfile(SuggestProfileRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $suggestion = $this->suggester->suggest(
            teamSize: (int) $validated['team_size'],
            durationWeeks: (int) $validated['duration_weeks'],
            externalCustomer: $request->boolean('external_customer'),
            hasSignedContract: $request->boolean('has_signed_contract'),
            criticality: Criticality::from($validated['criticality']),
        );

        return response()->json([
            'profile' => $suggestion['profile']->value,
            'label' => $suggestion['profile']->label(),
            'reason' => $suggestion['reason'],
        ]);
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $externalCustomer = $request->boolean('external_customer');
        $hasSignedContract = $request->boolean('has_signed_contract');
        $criticality = Criticality::from($validated['criticality']);

        $suggestion = $this->suggester->suggest(
            teamSize: (int) $validated['team_size'],
            durationWeeks: (int) $validated['duration_weeks'],
            externalCustomer: $externalCustomer,
            hasSignedContract: $hasSignedContract,
            criticality: $criticality,
        );

        $suggestedProfile = $suggestion['profile'];
        $profile = isset($validated['profile']) && $validated['profile'] !== ''
            ? Profile::from($validated['profile'])
            : $suggestedProfile;

        $project = DB::transaction(function () use (
            $request,
            $validated,
            $externalCustomer,
            $hasSignedContract,
            $criticality,
            $suggestedProfile,
            $profile,
        ): Project {
            $project = Project::create([
                'key' => $validated['key'],
                'name' => $validated['name'],
                'objective' => $validated['objective'] ?? null,
                'team_size' => (int) $validated['team_size'],
                'duration_weeks' => (int) $validated['duration_weeks'],
                'external_customer' => $externalCustomer,
                'has_signed_contract' => $hasSignedContract,
                'criticality' => $criticality,
                'suggested_profile' => $suggestedProfile,
                'profile' => $profile,
                'profile_overridden' => $profile !== $suggestedProfile,
                'status' => ProjectStatus::Draft,
                'owner_id' => $request->user()->id,
            ]);

            $project->users()->attach($request->user()->id, [
                'project_role' => 'owner',
            ]);

            return $project;
        });

        return redirect()
            ->route('projects.show', $project)
            ->with('status', 'Project created as Draft.');
    }

    public function show(Project $project): View
    {
        Gate::authorize('view', $project);

        $project->load(['owner', 'users']);

        $suggestion = $this->suggester->suggest(
            teamSize: $project->team_size,
            durationWeeks: $project->duration_weeks,
            externalCustomer: $project->external_customer,
            hasSignedContract: $project->has_signed_contract,
            criticality: $project->criticality,
        );

        return view('projects.show', [
            'project' => $project,
            'profileSuggestionReason' => $suggestion['reason'],
        ]);
    }

    public function edit(Project $project): View
    {
        Gate::authorize('update', $project);

        $suggestion = $this->suggester->suggest(
            teamSize: $project->team_size,
            durationWeeks: $project->duration_weeks,
            externalCustomer: $project->external_customer,
            hasSignedContract: $project->has_signed_contract,
            criticality: $project->criticality,
        );

        return view('projects.edit', [
            'project' => $project,
            'suggestion' => $suggestion,
        ]);
    }

    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        $validated = $request->validated();
        $externalCustomer = $request->boolean('external_customer');
        $hasSignedContract = $request->boolean('has_signed_contract');
        $criticality = Criticality::from($validated['criticality']);

        $suggestion = $this->suggester->suggest(
            teamSize: (int) $validated['team_size'],
            durationWeeks: (int) $validated['duration_weeks'],
            externalCustomer: $externalCustomer,
            hasSignedContract: $hasSignedContract,
            criticality: $criticality,
        );

        $suggestedProfile = $suggestion['profile'];
        $profile = isset($validated['profile']) && $validated['profile'] !== ''
            ? Profile::from($validated['profile'])
            : $project->profile;

        $project->fill([
            'name' => $validated['name'],
            'objective' => $validated['objective'] ?? null,
            'team_size' => (int) $validated['team_size'],
            'duration_weeks' => (int) $validated['duration_weeks'],
            'external_customer' => $externalCustomer,
            'has_signed_contract' => $hasSignedContract,
            'criticality' => $criticality,
            'suggested_profile' => $suggestedProfile,
            'profile' => $profile,
            'profile_overridden' => $profile !== $suggestedProfile,
        ]);

        $project->save();

        return redirect()
            ->route('projects.show', $project)
            ->with('status', 'Project updated.');
    }

    public function activate(Project $project): RedirectResponse
    {
        Gate::authorize('activate', $project);

        if ($project->isActive()) {
            abort(422, 'Project is already active.');
        }

        $project->status = ProjectStatus::Active;
        $project->save();

        return back()->with('status', 'Project activated.');
    }

    public function destroy(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('delete', $project);

        $request->validate([
            'confirm_key' => ['required', 'string', Rule::in([$project->key])],
        ], [
            'confirm_key.required' => "Type {$project->key} to confirm deletion.",
            'confirm_key.in' => "Type {$project->key} to confirm deletion.",
        ]);

        $projectKey = $project->key;
        $projectName = $project->name;

        DB::transaction(function () use ($project): void {
            $project->delete();
        });

        return redirect()
            ->route('projects.index')
            ->with('status', "Project {$projectKey} ({$projectName}) deleted.");
    }
}

<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="flex items-center gap-2 text-sm text-text-secondary">
            <a href="{{ route('projects.index') }}" class="hover:text-text-primary">Projects</a>
            <span>/</span>
            <a href="{{ route('projects.show', $project) }}" class="hover:text-text-primary font-mono text-xs">{{ $project->key }}</a>
            <span>/</span>
            <span class="font-mono text-xs text-text-primary">/sprints</span>
        </div>

        <section class="bg-surface border border-border rounded-lg p-6 shadow-[0_1px_2px_rgba(17,24,39,0.06)] space-y-5">
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl font-semibold tracking-tight text-text-primary">
                    <span class="font-mono">{{ $project->key }}</span> · {{ $project->name }}
                </h1>
                <x-profile-pill :profile="$project->profile" />
                <x-status-pill :status="$project->status" />
            </div>

            @include('projects.partials.tab-bar', ['project' => $project, 'activeTab' => 'sprints'])
        </section>

        <section class="bg-surface border border-border rounded-lg p-12 shadow-[0_1px_2px_rgba(17,24,39,0.06)] flex flex-col items-center justify-center text-center gap-3 min-h-[280px]">
            <h2 class="text-base font-semibold text-text-primary">
                Sprints — coming in Week 3
            </h2>
            <p class="text-sm text-text-secondary">
                Sprint planning and capacity tracking are not part of Week 1 scope.
            </p>
        </section>
    </div>
</x-app-layout>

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

        <section class="bg-surface border border-border rounded-lg p-12 shadow-[0_1px_2px_rgba(17,24,39,0.06)] flex flex-col items-center justify-center text-center gap-4 min-h-[320px]">
            <div class="w-12 h-12 rounded-full bg-surface-subtle text-neutral-text flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                </svg>
            </div>
            <h2 class="text-base font-semibold text-text-primary">
                Sprints are disabled for Lite projects
            </h2>
            <a
                href="{{ route('projects.show', $project) }}"
                class="inline-flex items-center justify-center px-4 py-2 rounded-md bg-primary hover:bg-primary-hover text-sm font-medium text-white focus:outline-none focus:ring-2 focus:ring-primary-hover focus:ring-offset-2 transition-colors duration-150"
            >
                Back to overview
            </a>
        </section>
    </div>
</x-app-layout>

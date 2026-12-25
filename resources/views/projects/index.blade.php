<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-text-primary">Projects</h1>
                <p class="mt-1 text-xs text-text-secondary">
                    Developers and QA see only projects they belong to.
                </p>
            </div>

            @can('create', \App\Models\Project::class)
                <a
                    href="{{ route('projects.create') }}"
                    class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-md bg-primary hover:bg-primary-hover text-sm font-medium text-white focus:outline-none focus:ring-2 focus:ring-primary-hover focus:ring-offset-2 transition-colors duration-150"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>New project</span>
                </a>
            @else
                <span class="relative group inline-flex">
                    <button
                        type="button"
                        disabled
                        aria-disabled="true"
                        aria-describedby="new-project-tooltip"
                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-md bg-[#93C5FD] text-white text-sm font-medium cursor-not-allowed"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        <span>New project</span>
                    </button>
                    <span
                        id="new-project-tooltip"
                        role="tooltip"
                        class="pointer-events-none opacity-0 group-hover:opacity-100 group-focus-within:opacity-100 transition-opacity duration-150 absolute top-full right-0 mt-1.5 px-2.5 py-1 rounded-md bg-text-primary text-white text-xs whitespace-nowrap shadow-[0_4px_12px_rgba(17,24,39,0.08)] z-10"
                    >
                        Admin or PM only
                    </span>
                </span>
            @endcan
        </div>

        @if (session('status'))
            <div class="rounded-md bg-success-subtle px-4 py-3 text-sm font-medium text-success border border-border">
                {{ session('status') }}
            </div>
        @endif

        @if ($projects->isEmpty())
            <section class="bg-surface border border-dashed border-border-strong rounded-lg p-12 flex flex-col items-center justify-center text-center gap-3">
                <p class="text-sm text-text-secondary">No projects yet.</p>
                @can('create', \App\Models\Project::class)
                    <a
                        href="{{ route('projects.create') }}"
                        class="inline-flex items-center justify-center px-4 py-2 rounded-md bg-primary hover:bg-primary-hover text-sm font-medium text-white focus:outline-none focus:ring-2 focus:ring-primary-hover focus:ring-offset-2 transition-colors duration-150"
                    >
                        Create project
                    </a>
                @endcan
            </section>
        @else
            <section class="w-full bg-surface border border-border rounded-lg shadow-[0_1px_2px_rgba(17,24,39,0.06)] overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead class="bg-surface-subtle border-b border-border">
                        <tr class="h-12">
                            <th scope="col" class="px-4 text-xs font-medium uppercase tracking-[0.04em] text-neutral-text">Key</th>
                            <th scope="col" class="px-4 text-xs font-medium uppercase tracking-[0.04em] text-neutral-text">Name</th>
                            <th scope="col" class="px-4 text-xs font-medium uppercase tracking-[0.04em] text-neutral-text">Profile</th>
                            <th scope="col" class="px-4 text-xs font-medium uppercase tracking-[0.04em] text-neutral-text">Status</th>
                            <th scope="col" class="px-4 text-xs font-medium uppercase tracking-[0.04em] text-neutral-text">Team</th>
                            <th scope="col" class="px-4 text-xs font-medium uppercase tracking-[0.04em] text-neutral-text">Duration</th>
                            <th scope="col" class="px-4 text-xs font-medium uppercase tracking-[0.04em] text-neutral-text">Criticality</th>
                            <th scope="col" class="px-4 text-xs font-medium uppercase tracking-[0.04em] text-neutral-text">Owner</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($projects as $project)
                            <tr class="h-12 hover:bg-bg-page transition-colors duration-150">
                                <td class="px-4 font-mono text-xs font-medium text-text-secondary whitespace-nowrap">
                                    {{ $project->key }}
                                </td>
                                <td class="px-4 text-sm font-medium text-text-primary">
                                    <a href="{{ route('projects.show', $project) }}" class="hover:text-primary focus:outline-none focus:underline">
                                        {{ $project->name }}
                                    </a>
                                </td>
                                <td class="px-4">
                                    <x-profile-pill :profile="$project->profile" />
                                </td>
                                <td class="px-4">
                                    <x-status-pill :status="$project->status" />
                                </td>
                                <td class="px-4 text-sm text-text-primary tabular-nums whitespace-nowrap">
                                    {{ $project->team_size }}
                                </td>
                                <td class="px-4 text-sm text-text-primary tabular-nums whitespace-nowrap">
                                    {{ $project->duration_weeks }}w
                                </td>
                                <td class="px-4">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $project->criticality->badgeClasses() }}">
                                        {{ $project->criticality->label() }}
                                    </span>
                                </td>
                                <td class="px-4 text-sm text-text-secondary whitespace-nowrap">
                                    {{ $project->owner?->name ?? '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        @endif
    </div>
</x-app-layout>

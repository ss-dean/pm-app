<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="flex items-center gap-2 text-sm text-text-secondary">
            <a href="{{ route('projects.index') }}" class="hover:text-text-primary">Projects</a>
            <span>/</span>
            <span class="font-mono text-xs">{{ $project->key }}</span>
            <span class="text-text-primary font-medium truncate">{{ $project->name }}</span>
        </div>

        @if (session('status'))
            <div class="rounded-md bg-success-subtle px-4 py-3 text-sm font-medium text-success border border-border">
                {{ session('status') }}
            </div>
        @endif

        <section class="bg-surface border border-border rounded-lg p-6 shadow-[0_1px_2px_rgba(17,24,39,0.06)] space-y-5">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="space-y-1.5 min-w-0">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl font-semibold tracking-tight text-text-primary">
                            <span class="font-mono">{{ $project->key }}</span> · {{ $project->name }}
                        </h1>
                        <x-profile-pill :profile="$project->profile" />
                        <x-status-pill :status="$project->status" />
                    </div>

                    @if ($project->isDraft())
                        <p class="text-sm text-text-secondary">
                            Project is a draft — board and sprints are disabled
                        </p>
                    @endif
                </div>

                <div class="flex items-center gap-2.5 shrink-0">
                    @can('update', $project)
                        <a
                            href="{{ route('projects.edit', $project) }}"
                            class="inline-flex items-center justify-center px-3.5 py-2 rounded-md border border-border-strong bg-surface hover:bg-surface-subtle text-sm font-medium text-text-primary focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 transition-colors duration-150"
                        >
                            Edit
                        </a>
                    @endcan

                    @if ($project->isDraft())
                        @can('activate', $project)
                            <form method="POST" action="{{ route('projects.activate', $project) }}">
                                @csrf
                                <button
                                    type="submit"
                                    class="inline-flex items-center justify-center px-4 py-2 rounded-md bg-primary hover:bg-primary-hover text-sm font-medium text-white focus:outline-none focus:ring-2 focus:ring-primary-hover focus:ring-offset-2 transition-colors duration-150"
                                >
                                    Make Active
                                </button>
                            </form>
                        @else
                            <span class="relative group inline-flex">
                                <button
                                    type="button"
                                    disabled
                                    aria-disabled="true"
                                    aria-describedby="activate-tooltip"
                                    class="inline-flex items-center justify-center px-4 py-2 rounded-md bg-[#93C5FD] text-white text-sm font-medium cursor-not-allowed"
                                >
                                    Make Active
                                </button>
                                <span
                                    id="activate-tooltip"
                                    role="tooltip"
                                    class="pointer-events-none opacity-0 group-hover:opacity-100 group-focus-within:opacity-100 transition-opacity duration-150 absolute top-full right-0 mt-1.5 px-2.5 py-1 rounded-md bg-text-primary text-white text-xs whitespace-nowrap shadow-[0_4px_12px_rgba(17,24,39,0.08)] z-10"
                                >
                                    Admin or PM only
                                </span>
                            </span>
                        @endcan
                    @endif
                </div>
            </div>

            <div class="pt-4 border-t border-border grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
                <div class="space-y-1">
                    <span class="block text-xs font-medium uppercase tracking-[0.04em] text-text-secondary">Team size</span>
                    <span class="text-sm font-medium text-text-primary tabular-nums">{{ $project->team_size }} members</span>
                </div>
                <div class="space-y-1">
                    <span class="block text-xs font-medium uppercase tracking-[0.04em] text-text-secondary">Duration</span>
                    <span class="text-sm font-medium text-text-primary tabular-nums">{{ $project->duration_weeks }} weeks</span>
                </div>
                <div class="space-y-1">
                    <span class="block text-xs font-medium uppercase tracking-[0.04em] text-text-secondary">Criticality</span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $project->criticality->badgeClasses() }}">
                        {{ $project->criticality->label() }}
                    </span>
                </div>
                <div class="space-y-1">
                    <span class="block text-xs font-medium uppercase tracking-[0.04em] text-text-secondary">External customer</span>
                    <span class="text-sm font-medium text-text-primary">{{ $project->external_customer ? 'Yes' : 'No' }}</span>
                </div>
                <div class="space-y-1">
                    <span class="block text-xs font-medium uppercase tracking-[0.04em] text-text-secondary">Contract</span>
                    <span class="text-sm font-medium text-text-primary">{{ $project->has_signed_contract ? 'Yes' : 'No' }}</span>
                </div>
                <div class="space-y-1">
                    <span class="block text-xs font-medium uppercase tracking-[0.04em] text-text-secondary">Created</span>
                    <span class="text-sm font-medium text-text-primary tabular-nums">{{ $project->created_at->format('M j, Y') }}</span>
                </div>
            </div>

            @include('projects.partials.tab-bar', ['project' => $project, 'activeTab' => 'overview'])
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <section class="lg:col-span-2 bg-surface border border-border rounded-lg p-6 shadow-[0_1px_2px_rgba(17,24,39,0.06)] space-y-5">
                <div class="space-y-2">
                    <h2 class="text-base font-semibold text-text-primary">Objective</h2>
                    <p class="text-sm text-text-secondary leading-relaxed">
                        {{ $project->objective ?: 'No objective recorded.' }}
                    </p>
                </div>

                <div class="pt-4 border-t border-border space-y-3">
                    <div class="p-4 rounded-md bg-bg-page border border-border space-y-1.5">
                        <span class="block text-xs font-medium uppercase tracking-[0.04em] text-text-secondary">Profile suggestion rule</span>
                        <div class="flex flex-wrap items-center gap-2">
                            <x-profile-pill :profile="$project->suggested_profile" />
                            <span class="text-sm font-medium text-text-primary">{{ $profileSuggestionReason }}</span>
                        </div>
                    </div>

                    @if ($project->profile_overridden)
                        <div class="p-3 rounded-md bg-warning-subtle text-warning-text text-xs font-medium">
                            Overridden — suggestion was {{ $project->suggested_profile->label() }}. Active profile is {{ $project->profile->label() }}.
                        </div>
                    @endif
                </div>
            </section>

            <aside class="bg-surface border border-border rounded-lg p-6 shadow-[0_1px_2px_rgba(17,24,39,0.06)] space-y-4">
                <h2 class="text-base font-semibold text-text-primary">Assigned Members</h2>

                @if ($project->users->isEmpty())
                    <p class="text-sm text-text-secondary">No members assigned yet.</p>
                @else
                    <ul class="space-y-3">
                        @foreach ($project->users as $member)
                            @php
                                $initials = collect(explode(' ', trim($member->name)))
                                    ->filter()
                                    ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                                    ->take(2)
                                    ->implode('');
                            @endphp
                            <li class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="w-7 h-7 rounded-full bg-primary-subtle text-primary text-xs font-medium inline-flex items-center justify-center shrink-0">
                                        {{ $initials }}
                                    </span>
                                    <span class="text-sm text-text-primary truncate">{{ $member->name }}</span>
                                </div>
                                <span class="px-2 py-0.5 rounded-full bg-surface-subtle text-neutral-text text-xs font-medium capitalize whitespace-nowrap">
                                    {{ $member->pivot->project_role ?? 'member' }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </aside>
        </div>
    </div>
</x-app-layout>

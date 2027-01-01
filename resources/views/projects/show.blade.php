<x-app-layout>
    <div class="max-w-[1040px] mx-auto p-lg flex flex-col gap-lg">
        <div class="flex items-center gap-sm font-body text-body text-text-secondary">
            <a href="{{ route('projects.index') }}" class="hover:text-text-primary">Projects</a>
            <span>/</span>
            <span class="font-task text-task-key">{{ $project->key }}</span>
            <span class="font-body text-body-medium text-text-primary truncate">{{ $project->name }}</span>
        </div>

        @if (session('status'))
            <div class="rounded-control bg-success-subtle px-md py-sm font-body text-body-medium text-success border border-border">
                {{ session('status') }}
            </div>
        @endif

        <section class="bg-surface border border-border rounded-card p-lg shadow-[0_1px_2px_rgba(17,24,39,0.06)] flex flex-col gap-md">
            <div class="flex flex-wrap items-start justify-between gap-md">
                <div class="flex flex-col gap-xs min-w-0">
                    <div class="flex flex-wrap items-center gap-sm">
                        <h1 class="font-title text-page-title text-text-primary">
                            <span class="font-task text-task-key">{{ $project->key }}</span> · {{ $project->name }}
                        </h1>
                        <x-profile-pill :profile="$project->profile" />
                        <x-status-pill :status="$project->status" />
                    </div>

                    @if ($project->isDraft())
                        <p class="font-body text-body text-text-secondary">
                            Project is a draft — board and sprints are disabled
                        </p>
                    @endif
                </div>

                <div class="flex items-center gap-sm shrink-0">
                    @can('update', $project)
                        <a
                            href="{{ route('projects.edit', $project) }}"
                            class="h-[36px] inline-flex items-center justify-center px-md rounded-control border border-border-strong bg-surface hover:bg-surface-subtle font-body text-body-medium text-text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 transition-colors duration-state-change ease-state-change"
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
                                    class="h-[36px] inline-flex items-center justify-center px-md rounded-control bg-primary hover:bg-primary-hover font-body text-body-medium text-on-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-hover focus-visible:ring-offset-2 transition-colors duration-state-change ease-state-change"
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
                                    class="h-[36px] inline-flex items-center justify-center px-md rounded-control bg-[#93C5FD] text-on-primary font-body text-body-medium cursor-not-allowed"
                                >
                                    Make Active
                                </button>
                                <span
                                    id="activate-tooltip"
                                    role="tooltip"
                                    class="pointer-events-none opacity-0 group-hover:opacity-100 group-focus-within:opacity-100 transition-opacity duration-state-change ease-state-change absolute top-full right-0 mt-xs px-sm py-xs rounded-control bg-text-primary text-on-primary font-metadata text-metadata whitespace-nowrap shadow-[0_4px_12px_rgba(17,24,39,0.08)] z-10"
                                >
                                    Admin or PM only
                                </span>
                            </span>
                        @endcan
                    @endif
                </div>
            </div>

            <div class="pt-md border-t border-border grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-md">
                <div class="space-y-1">
                    <span class="block font-metadata text-metadata uppercase text-text-secondary">Team size</span>
                    <span class="font-body text-body-medium text-text-primary tabular-nums">{{ $project->team_size }} members</span>
                </div>
                <div class="space-y-1">
                    <span class="block font-metadata text-metadata uppercase text-text-secondary">Duration</span>
                    <span class="font-body text-body-medium text-text-primary tabular-nums">{{ $project->duration_weeks }} weeks</span>
                </div>
                <div class="space-y-1">
                    <span class="block font-metadata text-metadata uppercase text-text-secondary">Criticality</span>
                    <span class="inline-flex items-center px-sm py-0.5 rounded-chip font-metadata text-metadata {{ $project->criticality->badgeClasses() }}">
                        {{ $project->criticality->label() }}
                    </span>
                </div>
                <div class="space-y-1">
                    <span class="block font-metadata text-metadata uppercase text-text-secondary">External customer</span>
                    <span class="font-body text-body-medium text-text-primary">{{ $project->external_customer ? 'Yes' : 'No' }}</span>
                </div>
                <div class="space-y-1">
                    <span class="block font-metadata text-metadata uppercase text-text-secondary">Contract</span>
                    <span class="font-body text-body-medium text-text-primary">{{ $project->has_signed_contract ? 'Yes' : 'No' }}</span>
                </div>
                <div class="space-y-1">
                    <span class="block font-metadata text-metadata uppercase text-text-secondary">Created</span>
                    <span class="font-body text-body-medium text-text-primary tabular-nums">{{ $project->created_at->format('M j, Y') }}</span>
                </div>
            </div>

            @include('projects.partials.tab-bar', ['project' => $project, 'activeTab' => 'overview'])
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-lg">
            <section class="lg:col-span-2 bg-surface border border-border rounded-card p-lg shadow-[0_1px_2px_rgba(17,24,39,0.06)] flex flex-col gap-md">
                <div class="flex flex-col gap-xs">
                    <h2 class="font-section text-section text-text-primary">Objective</h2>
                    <p class="font-body text-body text-text-secondary leading-relaxed">
                        {{ $project->objective ?: 'No objective recorded.' }}
                    </p>
                </div>

                <div class="pt-md border-t border-border flex flex-col gap-sm">
                    <div class="p-md rounded-control bg-bg-page border border-border flex flex-col gap-xs">
                        <span class="block font-metadata text-metadata uppercase text-text-secondary">Profile suggestion rule</span>
                        <div class="flex flex-wrap items-center gap-sm">
                            <x-profile-pill :profile="$project->suggested_profile" />
                            <span class="font-body text-body-medium text-text-primary">{{ $profileSuggestionReason }}</span>
                        </div>
                    </div>

                    @if ($project->profile_overridden)
                        <div class="p-sm rounded-control bg-warning-subtle text-warning-text font-metadata text-metadata">
                            Overridden — suggestion was {{ $project->suggested_profile->label() }}. Active profile is {{ $project->profile->label() }}.
                        </div>
                    @endif
                </div>
            </section>

            <aside class="bg-surface border border-border rounded-card p-lg shadow-[0_1px_2px_rgba(17,24,39,0.06)] flex flex-col gap-md">
                <h2 class="font-section text-section text-text-primary">Assigned Members</h2>

                @if ($project->users->isEmpty())
                    <p class="font-body text-body text-text-secondary">No members assigned yet.</p>
                @else
                    <ul class="flex flex-col gap-sm">
                        @foreach ($project->users as $member)
                            @php
                                $initials = collect(explode(' ', trim($member->name)))
                                    ->filter()
                                    ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                                    ->take(2)
                                    ->implode('');
                            @endphp
                            <li class="flex items-center justify-between gap-sm">
                                <div class="flex items-center gap-sm min-w-0">
                                    <span class="w-lg h-lg rounded-pill bg-primary-subtle text-primary font-metadata text-metadata inline-flex items-center justify-center shrink-0">
                                        {{ $initials }}
                                    </span>
                                    <span class="font-body text-body text-text-primary truncate">{{ $member->name }}</span>
                                </div>
                                <span class="px-sm py-0.5 rounded-pill bg-surface-subtle text-neutral-text font-metadata text-metadata uppercase whitespace-nowrap">
                                    {{ $member->pivot->project_role ?? 'member' }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </aside>
        </div>

        @include('projects.partials.danger-zone', ['project' => $project])
        @include('projects.partials.delete-project-modal')
    </div>
</x-app-layout>

@php
    $activeTab = $activeTab ?? 'overview';
    $activeClasses = 'py-2.5 border-b-2 border-primary text-primary text-sm font-medium whitespace-nowrap';
    $inactiveClasses = 'py-2.5 border-b-2 border-transparent text-text-secondary hover:text-text-primary text-sm font-normal whitespace-nowrap transition-colors duration-150';
    $disabledClasses = 'py-2.5 border-b-2 border-transparent text-text-muted cursor-not-allowed text-sm font-normal whitespace-nowrap inline-flex items-center gap-1.5';
@endphp

<div class="pt-2 border-t border-border">
    <nav aria-label="Project sections" class="flex items-center gap-6 overflow-x-auto">
        <a
            href="{{ route('projects.show', $project) }}"
            @if ($activeTab === 'overview') aria-current="page" @endif
            class="{{ $activeTab === 'overview' ? $activeClasses : $inactiveClasses }}"
        >
            Overview
        </a>

        <a
            href="{{ route('projects.board.index', $project) }}"
            data-testid="board-tab"
            @if ($activeTab === 'board') aria-current="page" @endif
            class="{{ $activeTab === 'board' ? $activeClasses : $inactiveClasses }}"
        >
            Board
        </a>

        <a
            href="{{ route('projects.backlog.index', $project) }}"
            data-testid="backlog-tab"
            @if ($activeTab === 'backlog') aria-current="page" @endif
            class="{{ $activeTab === 'backlog' ? $activeClasses : $inactiveClasses }}"
        >
            Backlog
        </a>

        @unless ($project->profile->hidesSprints())
            <a
                href="{{ route('projects.sprints', $project) }}"
                data-testid="sprints-tab"
                @if ($activeTab === 'sprints') aria-current="page" @endif
                class="{{ $activeTab === 'sprints' ? $activeClasses : $inactiveClasses }}"
            >
                Sprints
            </a>
        @endunless

        <span aria-disabled="true" class="{{ $disabledClasses }}">
            <span>Bugs</span>
            <span class="px-1.5 py-0.5 rounded bg-surface-subtle text-neutral-text text-[10px] font-medium uppercase tracking-wider">Week 2</span>
        </span>

        <span aria-disabled="true" class="{{ $disabledClasses }}">
            <span>Extension</span>
            <span class="px-1.5 py-0.5 rounded bg-surface-subtle text-neutral-text text-[10px] font-medium uppercase tracking-wider">Week 2</span>
        </span>
    </nav>

    @if ($project->profile->hidesSprints())
        <p class="mt-2 text-xs text-text-secondary">
            Sprints hidden for Lite profile.
        </p>
    @endif
</div>

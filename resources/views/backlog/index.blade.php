@php
    $canManageBacklog = Auth::user()->can('create', [\App\Models\BacklogItem::class, $project]);
    $canReorder = Auth::user()->can('reorderBacklog', [\App\Models\BacklogItem::class, $project]);
    $reorderUrl = route('projects.backlog.reorder', $project);
    $initialOpenCreate = $errors->any() && old('_form') === 'create';
@endphp

<x-app-layout>
    <div
        x-data="backlogPage({
            reorderUrl: @js($reorderUrl),
            canReorder: @js($canReorder),
            openCreate: @js($initialOpenCreate),
        })"
        class="max-w-[1200px] mx-auto p-lg flex flex-col gap-lg"
    >
        <!-- Breadcrumb -->
        <div class="flex items-center gap-sm font-body text-body text-text-secondary">
            <a href="{{ route('projects.index') }}" class="hover:text-text-primary">Projects</a>
            <span>/</span>
            <a href="{{ route('projects.show', $project) }}" class="font-task text-task-key hover:text-text-primary">{{ $project->key }}</a>
            <span>/</span>
            <span class="font-body text-body-medium text-text-primary">Backlog</span>
        </div>

        @if (session('status'))
            <div class="rounded-control bg-success-subtle px-md py-sm font-body text-body-medium text-success border border-border">
                {{ session('status') }}
            </div>
        @endif

        <!-- Toast -->
        <div
            x-show="toast.visible"
            x-cloak
            x-transition
            role="status"
            aria-live="polite"
            class="fixed bottom-6 right-6 z-50 px-md py-sm rounded-control shadow-[0_4px_12px_rgba(17,24,39,0.08)] font-body text-body-medium"
            :class="{
                'bg-[#15803D] text-[#FFFFFF]': toast.type === 'success',
                'bg-[#DC2626] text-[#FFFFFF]': toast.type === 'danger',
                'bg-[#2563EB] text-[#FFFFFF]': toast.type === 'info',
            }"
            x-text="toast.message"
        ></div>

        <!-- Header Card + Tabs -->
        <section class="bg-surface border border-border rounded-card p-lg shadow-[0_1px_2px_rgba(17,24,39,0.06)] flex flex-col gap-md">
            <div class="flex flex-wrap items-start justify-between gap-md">
                <div class="flex flex-col gap-xs min-w-0">
                    <div class="flex flex-wrap items-center gap-sm">
                        <h1 class="font-title text-page-title text-text-primary">
                            <span class="font-task text-task-key">{{ $project->key }}</span> · Backlog
                        </h1>
                        <x-profile-pill :profile="$project->profile" />
                        <x-status-pill :status="$project->status" />
                    </div>
                    <p class="font-body text-body text-text-secondary">
                        {{ $items->count() }} {{ Str::plural('item', $items->count()) }}
                        @if ($hasActiveFilters)
                            matching current filters
                        @endif
                    </p>
                </div>

                @if ($canManageBacklog)
                    <button
                        type="button"
                        @click="showCreateModal = true"
                        class="h-[36px] inline-flex items-center justify-center gap-xs px-md rounded-control bg-primary hover:bg-primary-hover font-body text-body-medium text-on-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-hover focus-visible:ring-offset-2 transition-colors duration-state-change ease-state-change"
                    >
                        <span class="material-symbols-outlined text-body" aria-hidden="true">add</span>
                        <span>New Item</span>
                    </button>
                @else
                    <span class="relative group inline-flex">
                        <button
                            type="button"
                            disabled
                            aria-disabled="true"
                            aria-describedby="new-item-tooltip"
                            class="h-[36px] inline-flex items-center justify-center gap-xs px-md rounded-control bg-[#93C5FD] text-on-primary font-body text-body-medium cursor-not-allowed"
                        >
                            <span class="material-symbols-outlined text-body" aria-hidden="true">add</span>
                            <span>New Item</span>
                        </button>
                        <span
                            id="new-item-tooltip"
                            role="tooltip"
                            class="pointer-events-none opacity-0 group-hover:opacity-100 group-focus-within:opacity-100 transition-opacity duration-state-change absolute top-full right-0 mt-xs px-sm py-xs rounded-control bg-text-primary text-on-primary font-metadata text-metadata whitespace-nowrap shadow-[0_4px_12px_rgba(17,24,39,0.08)] z-10"
                        >
                            Admin, PM, or PO only
                        </span>
                    </span>
                @endif
            </div>

            @include('projects.partials.tab-bar', ['project' => $project, 'activeTab' => 'backlog'])
        </section>

        <!-- Filter Bar -->
        <section class="bg-surface border border-border rounded-card p-md shadow-[0_1px_2px_rgba(17,24,39,0.06)]">
            <form method="GET" action="{{ route('projects.backlog.index', $project) }}" class="flex flex-wrap items-end gap-sm">
                <div class="flex-1 min-w-[180px]">
                    <label for="filter-search" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Search</label>
                    <input
                        id="filter-search"
                        name="search"
                        type="text"
                        value="{{ $filters['search'] }}"
                        placeholder="Key or title..."
                        class="w-full h-[36px] rounded-control border-border focus:border-primary focus:ring-primary text-body"
                    >
                </div>

                <div>
                    <label for="filter-type" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Type</label>
                    <select id="filter-type" name="type" class="h-[36px] rounded-control border-border focus:border-primary focus:ring-primary text-body">
                        <option value="">All types</option>
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}" @selected($filters['type'] === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-status" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Status</label>
                    <select id="filter-status" name="status" class="h-[36px] rounded-control border-border focus:border-primary focus:ring-primary text-body">
                        <option value="">All statuses</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-priority" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Priority</label>
                    <select id="filter-priority" name="priority" class="h-[36px] rounded-control border-border focus:border-primary focus:ring-primary text-body">
                        <option value="">All priorities</option>
                        @foreach ($priorities as $priority)
                            <option value="{{ $priority->value }}" @selected($filters['priority'] === $priority->value)>{{ $priority->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-epic" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Epic</label>
                    <select id="filter-epic" name="epic_id" class="h-[36px] rounded-control border-border focus:border-primary focus:ring-primary text-body">
                        <option value="">All epics</option>
                        @foreach ($epics as $epic)
                            <option value="{{ $epic->id }}" @selected($filters['epic_id'] === (string) $epic->id)>{{ $epic->key }} · {{ Str::limit($epic->title, 24) }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-assignee" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Assignee</label>
                    <select id="filter-assignee" name="assignee_id" class="h-[36px] rounded-control border-border focus:border-primary focus:ring-primary text-body">
                        <option value="">Anyone</option>
                        <option value="unassigned" @selected($filters['assignee_id'] === 'unassigned')>Unassigned</option>
                        @foreach ($members as $member)
                            <option value="{{ $member->id }}" @selected($filters['assignee_id'] === (string) $member->id)>{{ $member->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-xs">
                    <button
                        type="submit"
                        class="h-[36px] px-md rounded-control border border-border-strong bg-surface hover:bg-surface-subtle font-body text-body-medium text-text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                    >
                        Filter
                    </button>
                    @if ($hasActiveFilters)
                        <a
                            href="{{ route('projects.backlog.index', $project) }}"
                            class="h-[36px] inline-flex items-center px-sm rounded-control font-body text-body text-text-secondary hover:text-text-primary"
                        >
                            Clear
                        </a>
                    @endif
                </div>
            </form>
        </section>

        <!-- Backlog Table / Empty State -->
        <section class="bg-surface border border-border rounded-card shadow-[0_1px_2px_rgba(17,24,39,0.06)] overflow-hidden">
            @if ($items->isEmpty())
                <div class="p-2xl flex flex-col items-center justify-center text-center gap-sm">
                    <p class="font-section text-section text-text-primary">
                        @if ($hasActiveFilters)
                            No backlog items match your filters
                        @else
                            No backlog items yet
                        @endif
                    </p>
                    <p class="font-body text-body text-text-secondary max-w-md">
                        @if ($hasActiveFilters)
                            Try clearing your search or filter selections.
                        @else
                            Capture Epics, Stories, Tasks, and Bugs to prioritize work before moving items to the Board.
                        @endif
                    </p>
                    @if ($hasActiveFilters)
                        <a
                            href="{{ route('projects.backlog.index', $project) }}"
                            class="mt-xs h-[36px] inline-flex items-center px-md rounded-control border border-border-strong bg-surface hover:bg-surface-subtle font-body text-body-medium text-text-primary"
                        >
                            Clear filters
                        </a>
                    @elseif ($canManageBacklog)
                        <button
                            type="button"
                            @click="showCreateModal = true"
                            class="mt-xs h-[36px] inline-flex items-center gap-xs px-md rounded-control bg-primary hover:bg-primary-hover font-body text-body-medium text-on-primary"
                        >
                            <span class="material-symbols-outlined text-body" aria-hidden="true">add</span>
                            <span>Create first item</span>
                        </button>
                    @endif
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="h-[40px] border-b border-border bg-bg-page">
                                @if ($canReorder)
                                    <th class="w-[64px] px-sm font-metadata text-metadata uppercase text-text-secondary">Order</th>
                                @endif
                                <th class="px-md font-metadata text-metadata uppercase text-text-secondary whitespace-nowrap">Key</th>
                                <th class="px-sm font-metadata text-metadata uppercase text-text-secondary whitespace-nowrap">Type</th>
                                <th class="px-md font-metadata text-metadata uppercase text-text-secondary">Title</th>
                                <th class="px-sm font-metadata text-metadata uppercase text-text-secondary text-right whitespace-nowrap">Pts</th>
                                <th class="px-sm font-metadata text-metadata uppercase text-text-secondary whitespace-nowrap">Priority</th>
                                <th class="px-sm font-metadata text-metadata uppercase text-text-secondary whitespace-nowrap">Assignee</th>
                                <th class="px-sm font-metadata text-metadata uppercase text-text-secondary whitespace-nowrap">Status</th>
                                <th class="px-md font-metadata text-metadata uppercase text-text-secondary text-right whitespace-nowrap">Age</th>
                            </tr>
                        </thead>
                        <tbody x-ref="backlogList" class="divide-y divide-border">
                            @foreach ($items as $item)
                                @php
                                    $itemMetrics = $metrics->get($item->id, ['age_days' => 0, 'blocked_days' => 0]);
                                    $assigneeInitials = $item->assignee
                                        ? collect(explode(' ', trim($item->assignee->name)))
                                            ->filter()
                                            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                                            ->take(2)
                                            ->implode('')
                                        : null;
                                @endphp
                                <tr
                                    data-item-id="{{ $item->id }}"
                                    @if ($canReorder)
                                        draggable="true"
                                        @dragstart="onDragStart($event, {{ $item->id }})"
                                        @dragover.prevent="onDragOver($event)"
                                        @drop.prevent="onDrop($event, {{ $item->id }})"
                                        @dragend="onDragEnd()"
                                    @endif
                                    :class="draggingId === {{ $item->id }} ? 'opacity-50 bg-primary-subtle' : 'hover:bg-bg-page'"
                                    class="min-h-[48px] transition-colors duration-state-change"
                                >
                                    @if ($canReorder)
                                        <td class="px-sm py-sm whitespace-nowrap">
                                            <div class="flex items-center gap-0.5 text-text-muted">
                                                <span class="material-symbols-outlined text-body cursor-grab active:cursor-grabbing" title="Drag to reorder" aria-hidden="true">drag_indicator</span>
                                                <button
                                                    type="button"
                                                    @click="moveRow({{ $item->id }}, -1)"
                                                    class="p-0.5 rounded hover:bg-surface-subtle hover:text-text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                                                    aria-label="Move {{ $item->key }} up"
                                                >
                                                    <span class="material-symbols-outlined text-sm" aria-hidden="true">arrow_upward</span>
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="moveRow({{ $item->id }}, 1)"
                                                    class="p-0.5 rounded hover:bg-surface-subtle hover:text-text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                                                    aria-label="Move {{ $item->key }} down"
                                                >
                                                    <span class="material-symbols-outlined text-sm" aria-hidden="true">arrow_downward</span>
                                                </button>
                                            </div>
                                        </td>
                                    @endif
                                    <td class="px-md py-sm whitespace-nowrap">
                                        <a href="{{ route('projects.backlog.show', [$project, $item]) }}" class="font-task text-task-key text-text-secondary hover:text-primary">
                                            {{ $item->key }}
                                        </a>
                                    </td>
                                    <td class="px-sm py-sm whitespace-nowrap">
                                        <x-type-pill :type="$item->type" />
                                    </td>
                                    <td class="px-md py-sm">
                                        <div class="flex flex-wrap items-center gap-xs">
                                            <a href="{{ route('projects.backlog.show', [$project, $item]) }}" class="font-body text-body-medium text-text-primary hover:text-primary">
                                                {{ $item->title }}
                                            </a>
                                            @if ($item->epic)
                                                <a
                                                    href="{{ route('projects.backlog.show', [$project, $item->epic]) }}"
                                                    class="inline-flex items-center px-1.5 py-0.5 rounded-chip bg-[#EFF6FF] text-[#2563EB] font-task text-[11px] hover:underline whitespace-nowrap"
                                                    title="Parent Epic: {{ $item->epic->title }}"
                                                >
                                                    {{ $item->epic->key }}
                                                </a>
                                            @endif
                                            @if ($item->isEpic() && $item->children_count > 0)
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded-chip bg-surface-subtle text-neutral-text font-metadata text-[11px] whitespace-nowrap">
                                                    {{ $item->children_count }} {{ Str::plural('child', $item->children_count) }}
                                                </span>
                                            @endif
                                            @if ($item->isBlocked())
                                                <span
                                                    class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded-chip bg-[#FEE2E2] text-[#B91C1C] border border-[#FECACA] text-[11px] font-medium whitespace-nowrap"
                                                    title="Blocked: {{ $item->blocked_reason }} ({{ $item->blockedOwner?->name ?? 'Unassigned' }})"
                                                >
                                                    Blocked {{ $itemMetrics['blocked_days'] }}d
                                                </span>
                                            @endif
                                            @if ($item->isReopened())
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded-chip bg-[#FEF9C3] text-[#854D0E] text-[11px] font-medium whitespace-nowrap">
                                                    Reopened ×{{ $item->reopened_count }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-sm py-sm text-right font-body text-body text-text-secondary tabular-nums whitespace-nowrap">
                                        {{ $item->story_points ?? '—' }}
                                    </td>
                                    <td class="px-sm py-sm whitespace-nowrap">
                                        <x-priority-pill :priority="$item->priority" />
                                    </td>
                                    <td class="px-sm py-sm whitespace-nowrap">
                                        @if ($item->assignee)
                                            <span class="inline-flex items-center gap-xs" title="{{ $item->assignee->name }}">
                                                <span class="w-[24px] h-[24px] rounded-pill bg-primary-subtle text-primary text-[11px] font-medium inline-flex items-center justify-center shrink-0">
                                                    {{ $assigneeInitials }}
                                                </span>
                                                <span class="font-body text-body text-text-primary max-w-[110px] truncate">{{ $item->assignee->name }}</span>
                                            </span>
                                        @else
                                            <span class="font-body text-body text-text-muted">Unassigned</span>
                                        @endif
                                    </td>
                                    <td class="px-sm py-sm whitespace-nowrap">
                                        <x-item-status-pill :status="$item->status" />
                                    </td>
                                    <td class="px-md py-sm text-right font-body text-body text-text-secondary tabular-nums whitespace-nowrap" title="Working days (Mon–Fri) in current status">
                                        {{ $itemMetrics['age_days'] }}d
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <!-- Create Backlog Item Modal -->
        @if ($canManageBacklog)
            <div
                x-show="showCreateModal"
                x-cloak
                @keydown.escape.window="showCreateModal = false"
                class="fixed inset-0 z-50 flex items-center justify-center p-md bg-text-primary/40"
                role="dialog"
                aria-modal="true"
                aria-labelledby="create-item-title"
            >
                <div
                    @click.outside="showCreateModal = false"
                    class="w-full max-w-[640px] max-h-[90vh] overflow-y-auto bg-surface border border-border rounded-card shadow-[0_12px_32px_rgba(17,24,39,0.10)] p-lg flex flex-col gap-md"
                >
                    <div class="flex items-center justify-between gap-sm">
                        <h2 id="create-item-title" class="font-section text-section text-text-primary">New Backlog Item</h2>
                        <button
                            type="button"
                            @click="showCreateModal = false"
                            class="w-lg h-lg rounded-control text-text-secondary hover:bg-surface-subtle flex items-center justify-center focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                            aria-label="Close modal"
                        >
                            <span class="material-symbols-outlined text-section" aria-hidden="true">close</span>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('projects.backlog.store', $project) }}" class="flex flex-col gap-md" x-data="{ selectedType: @js(old('type', 'story')) }">
                        @csrf
                        <input type="hidden" name="_form" value="create">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-md">
                            <div>
                                <label for="create-type" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Type *</label>
                                <select id="create-type" name="type" x-model="selectedType" required class="w-full rounded-control border-border focus:border-primary focus:ring-primary text-body">
                                    @foreach ($types as $type)
                                        <option value="{{ $type->value }}" @selected(old('type', 'story') === $type->value)>{{ $type->label() }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('type')" class="mt-1" />
                            </div>

                            <div x-show="selectedType !== 'epic'">
                                <label for="create-epic" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Parent Epic</label>
                                <select id="create-epic" name="epic_id" class="w-full rounded-control border-border focus:border-primary focus:ring-primary text-body">
                                    <option value="">None</option>
                                    @foreach ($epics as $epic)
                                        <option value="{{ $epic->id }}" @selected(old('epic_id') == $epic->id)>{{ $epic->key }} · {{ $epic->title }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('epic_id')" class="mt-1" />
                            </div>
                        </div>

                        <div>
                            <label for="create-title" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Title *</label>
                            <input
                                id="create-title"
                                name="title"
                                type="text"
                                required
                                value="{{ old('title') }}"
                                placeholder="Concise summary of the work item"
                                class="w-full rounded-control border-border focus:border-primary focus:ring-primary text-body"
                            >
                            <x-input-error :messages="$errors->get('title')" class="mt-1" />
                        </div>

                        <div>
                            <label for="create-description" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Description</label>
                            <textarea
                                id="create-description"
                                name="description"
                                rows="3"
                                class="w-full rounded-control border-border focus:border-primary focus:ring-primary text-body"
                                placeholder="Context and details..."
                            >{{ old('description') }}</textarea>
                            <x-input-error :messages="$errors->get('description')" class="mt-1" />
                        </div>

                        <div>
                            <label for="create-ac" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Acceptance Criteria</label>
                            <textarea
                                id="create-ac"
                                name="acceptance_criteria"
                                rows="3"
                                class="w-full rounded-control border-border focus:border-primary focus:ring-primary text-body"
                                placeholder="- Given ...&#10;- When ...&#10;- Then ..."
                            >{{ old('acceptance_criteria') }}</textarea>
                            <x-input-error :messages="$errors->get('acceptance_criteria')" class="mt-1" />
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-sm">
                            <div>
                                <label for="create-points" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Points</label>
                                <input
                                    id="create-points"
                                    name="story_points"
                                    type="number"
                                    min="0"
                                    max="100"
                                    value="{{ old('story_points') }}"
                                    class="w-full rounded-control border-border focus:border-primary focus:ring-primary text-body tabular-nums"
                                >
                                <x-input-error :messages="$errors->get('story_points')" class="mt-1" />
                            </div>

                            <div>
                                <label for="create-priority" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Priority *</label>
                                <select id="create-priority" name="priority" required class="w-full rounded-control border-border focus:border-primary focus:ring-primary text-body">
                                    @foreach ($priorities as $priority)
                                        <option value="{{ $priority->value }}" @selected(old('priority', 'medium') === $priority->value)>{{ $priority->label() }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('priority')" class="mt-1" />
                            </div>

                            <div>
                                <label for="create-status" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Status</label>
                                <select id="create-status" name="status" class="w-full rounded-control border-border focus:border-primary focus:ring-primary text-body">
                                    @foreach ($statuses as $status)
                                        <option value="{{ $status->value }}" @selected(old('status', 'todo') === $status->value)>{{ $status->label() }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('status')" class="mt-1" />
                            </div>

                            <div>
                                <label for="create-assignee" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Assignee</label>
                                <select id="create-assignee" name="assignee_id" class="w-full rounded-control border-border focus:border-primary focus:ring-primary text-body">
                                    <option value="">Unassigned</option>
                                    @foreach ($members as $member)
                                        <option value="{{ $member->id }}" @selected(old('assignee_id') == $member->id)>{{ $member->name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('assignee_id')" class="mt-1" />
                            </div>
                        </div>

                        <div class="pt-sm border-t border-border flex items-center justify-end gap-sm">
                            <button
                                type="button"
                                @click="showCreateModal = false"
                                class="h-[36px] px-md rounded-control border border-border-strong bg-surface hover:bg-surface-subtle font-body text-body-medium text-text-primary"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                class="h-[36px] px-md rounded-control bg-primary hover:bg-primary-hover font-body text-body-medium text-on-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-hover focus-visible:ring-offset-2"
                            >
                                Create Item
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>

    <script>
        function backlogPage({ reorderUrl, canReorder, openCreate }) {
            return {
                reorderUrl,
                canReorder,
                showCreateModal: openCreate,
                draggingId: null,
                toast: { visible: false, message: '', type: 'info', timer: null },

                showToast(message, type = 'info') {
                    this.toast.message = message;
                    this.toast.type = type;
                    this.toast.visible = true;
                    clearTimeout(this.toast.timer);
                    this.toast.timer = setTimeout(() => { this.toast.visible = false; }, 2600);
                },

                onDragStart(event, id) {
                    if (!this.canReorder) return;
                    this.draggingId = id;
                    event.dataTransfer.effectAllowed = 'move';
                    event.dataTransfer.setData('text/plain', String(id));
                },

                onDragOver(event) {
                    if (!this.canReorder || this.draggingId === null) return;
                    event.dataTransfer.dropEffect = 'move';
                },

                async onDrop(event, targetId) {
                    if (!this.canReorder || this.draggingId === null || this.draggingId === targetId) return;
                    const tbody = this.$refs.backlogList;
                    const draggedRow = tbody.querySelector(`[data-item-id="${this.draggingId}"]`);
                    const targetRow = tbody.querySelector(`[data-item-id="${targetId}"]`);
                    if (!draggedRow || !targetRow) return;

                    const previousOrder = Array.from(tbody.querySelectorAll('tr[data-item-id]'));
                    const draggedIndex = previousOrder.indexOf(draggedRow);
                    const targetIndex = previousOrder.indexOf(targetRow);

                    if (draggedIndex < targetIndex) {
                        targetRow.after(draggedRow);
                    } else {
                        targetRow.before(draggedRow);
                    }

                    await this.persistOrder(previousOrder);
                    this.draggingId = null;
                },

                onDragEnd() {
                    this.draggingId = null;
                },

                async moveRow(itemId, direction) {
                    if (!this.canReorder) return;
                    const tbody = this.$refs.backlogList;
                    const rows = Array.from(tbody.querySelectorAll('tr[data-item-id]'));
                    const idx = rows.findIndex((r) => Number(r.dataset.itemId) === itemId);
                    const targetIdx = idx + direction;
                    if (idx < 0 || targetIdx < 0 || targetIdx >= rows.length) return;

                    if (direction < 0) {
                        rows[targetIdx].before(rows[idx]);
                    } else {
                        rows[targetIdx].after(rows[idx]);
                    }

                    await this.persistOrder(rows);
                },

                async persistOrder(previousRows) {
                    const tbody = this.$refs.backlogList;
                    const orderedIds = Array.from(tbody.querySelectorAll('tr[data-item-id]'))
                        .map((row) => Number(row.dataset.itemId));

                    try {
                        const response = await fetch(this.reorderUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            },
                            body: JSON.stringify({ ordered_ids: orderedIds }),
                        });

                        if (!response.ok) {
                            throw new Error('Reorder failed');
                        }

                        this.showToast('Backlog order saved.', 'success');
                    } catch (err) {
                        previousRows.forEach((row) => tbody.appendChild(row));
                        this.showToast('Could not save order. Reverted.', 'danger');
                    }
                },
            };
        }
    </script>
</x-app-layout>

@php
    $canUpdate = Auth::user()->can('update', $item);
    $canDelete = Auth::user()->can('delete', $item);
    $canBlock = Auth::user()->can('block', $item);
@endphp

<x-app-layout>
    <div class="max-w-[1120px] mx-auto p-lg flex flex-col gap-lg">
        <!-- Breadcrumb -->
        <div class="flex flex-wrap items-center gap-sm font-body text-body text-text-secondary">
            <a href="{{ route('projects.index') }}" class="hover:text-text-primary">Projects</a>
            <span>/</span>
            <a href="{{ route('projects.show', $project) }}" class="font-task text-task-key hover:text-text-primary">{{ $project->key }}</a>
            <span>/</span>
            <a href="{{ route('projects.backlog.index', $project) }}" class="hover:text-text-primary">Backlog</a>
            <span>/</span>
            <span class="font-task text-task-key text-text-primary">{{ $item->key }}</span>
        </div>

        @if (session('status'))
            <div class="rounded-control bg-success-subtle px-md py-sm font-body text-body-medium text-success border border-border">
                {{ session('status') }}
            </div>
        @endif

        <!-- Header Card -->
        <section class="bg-surface border border-border rounded-card p-lg shadow-[0_1px_2px_rgba(17,24,39,0.06)] flex flex-col gap-md">
            <div class="flex flex-wrap items-start justify-between gap-md">
                <div class="flex flex-col gap-xs min-w-0">
                    <div class="flex flex-wrap items-center gap-sm">
                        <span class="font-task text-task-key text-text-secondary">{{ $item->key }}</span>
                        <x-type-pill :type="$item->type" />
                        <x-item-status-pill :status="$item->status" />
                        <x-priority-pill :priority="$item->priority" />
                        @if ($item->isBlocked())
                            <span class="inline-flex items-center px-2 py-0.5 rounded-chip bg-[#FEE2E2] text-[#B91C1C] border border-[#FECACA] text-xs font-medium whitespace-nowrap">
                                Blocked {{ $blockedDays }}d
                            </span>
                        @endif
                        @if ($item->isReopened())
                            <span class="inline-flex items-center px-2 py-0.5 rounded-chip bg-[#FEF9C3] text-[#854D0E] text-xs font-medium whitespace-nowrap">
                                Reopened ×{{ $item->reopened_count }}
                            </span>
                        @endif
                    </div>
                    <h1 class="font-title text-page-title text-text-primary">{{ $item->title }}</h1>
                    @if ($item->epic)
                        <p class="font-body text-body text-text-secondary">
                            Parent Epic:
                            <a href="{{ route('projects.backlog.show', [$project, $item->epic]) }}" class="text-primary hover:underline">
                                <span class="font-task text-task-key">{{ $item->epic->key }}</span> · {{ $item->epic->title }}
                            </a>
                        </p>
                    @endif
                </div>

                <div class="flex items-center gap-sm shrink-0">
                    <a
                        href="{{ route('projects.board.index', $project) }}"
                        class="h-[36px] inline-flex items-center px-md rounded-control border border-border-strong bg-surface hover:bg-surface-subtle font-body text-body-medium text-text-primary"
                    >
                        View Board
                    </a>
                    @if ($canDelete)
                        <form method="POST" action="{{ route('projects.backlog.destroy', [$project, $item]) }}" onsubmit="return confirm('Delete {{ $item->key }}? This cannot be undone.');">
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="h-[36px] inline-flex items-center px-md rounded-control border border-[#FECACA] bg-[#FEE2E2] hover:bg-[#DC2626] text-[#B91C1C] hover:text-[#FFFFFF] font-body text-body-medium transition-colors duration-state-change"
                            >
                                Delete
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            @include('projects.partials.tab-bar', ['project' => $project, 'activeTab' => 'backlog'])
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-lg">
            <!-- Main Column -->
            <div class="lg:col-span-2 flex flex-col gap-lg">
                <!-- Content / Edit Form -->
                <section class="bg-surface border border-border rounded-card p-lg shadow-[0_1px_2px_rgba(17,24,39,0.06)] flex flex-col gap-md">
                    <h2 class="font-section text-section text-text-primary">Details</h2>

                    @if ($canUpdate)
                        <form method="POST" action="{{ route('projects.backlog.update', [$project, $item]) }}" class="flex flex-col gap-md" x-data="{ selectedType: @js(old('type', $item->type->value)) }">
                            @csrf
                            @method('PUT')

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-md">
                                <div>
                                    <label for="edit-type" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Type</label>
                                    <select id="edit-type" name="type" x-model="selectedType" required class="w-full rounded-control border-border focus:border-primary focus:ring-primary text-body">
                                        @foreach ($types as $type)
                                            <option value="{{ $type->value }}" @selected(old('type', $item->type->value) === $type->value)>{{ $type->label() }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('type')" class="mt-1" />
                                </div>

                                <div x-show="selectedType !== 'epic'">
                                    <label for="edit-epic" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Parent Epic</label>
                                    <select id="edit-epic" name="epic_id" class="w-full rounded-control border-border focus:border-primary focus:ring-primary text-body">
                                        <option value="">None</option>
                                        @foreach ($epics as $epic)
                                            <option value="{{ $epic->id }}" @selected(old('epic_id', $item->epic_id) == $epic->id)>{{ $epic->key }} · {{ $epic->title }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('epic_id')" class="mt-1" />
                                </div>
                            </div>

                            <div>
                                <label for="edit-title" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Title</label>
                                <input id="edit-title" name="title" type="text" required value="{{ old('title', $item->title) }}" class="w-full rounded-control border-border focus:border-primary focus:ring-primary text-body">
                                <x-input-error :messages="$errors->get('title')" class="mt-1" />
                            </div>

                            <div>
                                <label for="edit-description" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Description</label>
                                <textarea id="edit-description" name="description" rows="4" class="w-full rounded-control border-border focus:border-primary focus:ring-primary text-body">{{ old('description', $item->description) }}</textarea>
                                <x-input-error :messages="$errors->get('description')" class="mt-1" />
                            </div>

                            <div>
                                <label for="edit-ac" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Acceptance Criteria</label>
                                <textarea id="edit-ac" name="acceptance_criteria" rows="4" class="w-full rounded-control border-border focus:border-primary focus:ring-primary text-body">{{ old('acceptance_criteria', $item->acceptance_criteria) }}</textarea>
                                <x-input-error :messages="$errors->get('acceptance_criteria')" class="mt-1" />
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-sm">
                                <div>
                                    <label for="edit-points" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Story Points</label>
                                    <input id="edit-points" name="story_points" type="number" min="0" max="100" value="{{ old('story_points', $item->story_points) }}" class="w-full rounded-control border-border focus:border-primary focus:ring-primary text-body tabular-nums">
                                    <x-input-error :messages="$errors->get('story_points')" class="mt-1" />
                                </div>

                                <div>
                                    <label for="edit-priority" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Priority</label>
                                    <select id="edit-priority" name="priority" required class="w-full rounded-control border-border focus:border-primary focus:ring-primary text-body">
                                        @foreach ($priorities as $priority)
                                            <option value="{{ $priority->value }}" @selected(old('priority', $item->priority->value) === $priority->value)>{{ $priority->label() }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('priority')" class="mt-1" />
                                </div>

                                <div>
                                    <label for="edit-status" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Status</label>
                                    <select id="edit-status" name="status" class="w-full rounded-control border-border focus:border-primary focus:ring-primary text-body">
                                        @foreach ($statuses as $status)
                                            <option value="{{ $status->value }}" @selected(old('status', $item->status->value) === $status->value)>{{ $status->label() }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('status')" class="mt-1" />
                                </div>

                                <div>
                                    <label for="edit-assignee" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Assignee</label>
                                    <select id="edit-assignee" name="assignee_id" class="w-full rounded-control border-border focus:border-primary focus:ring-primary text-body">
                                        <option value="">Unassigned</option>
                                        @foreach ($members as $member)
                                            <option value="{{ $member->id }}" @selected(old('assignee_id', $item->assignee_id) == $member->id)>{{ $member->name }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('assignee_id')" class="mt-1" />
                                </div>
                            </div>

                            <div>
                                <label for="edit-note" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Status Transition Note (optional)</label>
                                <input id="edit-note" name="status_note" type="text" value="{{ old('status_note') }}" placeholder="Recorded in move history if status changes" class="w-full rounded-control border-border focus:border-primary focus:ring-primary text-body">
                            </div>

                            <div class="pt-sm border-t border-border flex justify-end">
                                <button
                                    type="submit"
                                    class="h-[36px] px-md rounded-control bg-primary hover:bg-primary-hover font-body text-body-medium text-on-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-hover focus-visible:ring-offset-2"
                                >
                                    Save Changes
                                </button>
                            </div>
                        </form>
                    @else
                        <div class="flex flex-col gap-md">
                            <div>
                                <span class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Description</span>
                                <p class="font-body text-body text-text-primary whitespace-pre-line">{{ $item->description ?: 'No description provided.' }}</p>
                            </div>
                            <div class="pt-md border-t border-border">
                                <span class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Acceptance Criteria</span>
                                <p class="font-body text-body text-text-primary whitespace-pre-line">{{ $item->acceptance_criteria ?: 'No acceptance criteria recorded.' }}</p>
                            </div>
                            <div class="pt-md border-t border-border grid grid-cols-2 sm:grid-cols-3 gap-md">
                                <div>
                                    <span class="block font-metadata text-metadata uppercase text-text-secondary">Story Points</span>
                                    <span class="font-body text-body-medium text-text-primary tabular-nums">{{ $item->story_points ?? '—' }}</span>
                                </div>
                                <div>
                                    <span class="block font-metadata text-metadata uppercase text-text-secondary">Assignee</span>
                                    <span class="font-body text-body-medium text-text-primary">{{ $item->assignee?->name ?? 'Unassigned' }}</span>
                                </div>
                            </div>
                        </div>
                    @endif
                </section>

                <!-- Epic Children -->
                @if ($item->isEpic())
                    <section class="bg-surface border border-border rounded-card p-lg shadow-[0_1px_2px_rgba(17,24,39,0.06)] flex flex-col gap-md">
                        <h2 class="font-section text-section text-text-primary">Child Items ({{ $item->children->count() }})</h2>
                        @if ($item->children->isEmpty())
                            <p class="font-body text-body text-text-secondary">No child items linked to this Epic yet.</p>
                        @else
                            <ul class="divide-y divide-border">
                                @foreach ($item->children as $child)
                                    <li class="py-sm flex flex-wrap items-center justify-between gap-sm">
                                        <div class="flex items-center gap-sm min-w-0">
                                            <a href="{{ route('projects.backlog.show', [$project, $child]) }}" class="font-task text-task-key text-text-secondary hover:text-primary shrink-0">{{ $child->key }}</a>
                                            <x-type-pill :type="$child->type" />
                                            <a href="{{ route('projects.backlog.show', [$project, $child]) }}" class="font-body text-body-medium text-text-primary hover:text-primary truncate">{{ $child->title }}</a>
                                        </div>
                                        <div class="flex items-center gap-sm shrink-0">
                                            <span class="font-body text-body text-text-secondary">{{ $child->assignee?->name ?? 'Unassigned' }}</span>
                                            <x-item-status-pill :status="$child->status" />
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </section>
                @endif

                <!-- Status Move History -->
                <section class="bg-surface border border-border rounded-card p-lg shadow-[0_1px_2px_rgba(17,24,39,0.06)] flex flex-col gap-md">
                    <h2 class="font-section text-section text-text-primary">Status History</h2>
                    @if ($item->statusHistories->isEmpty())
                        <p class="font-body text-body text-text-secondary">No status transitions recorded yet.</p>
                    @else
                        <ol class="flex flex-col gap-sm">
                            @foreach ($item->statusHistories as $entry)
                                <li class="p-sm rounded-control bg-bg-page border border-border flex flex-col gap-xs">
                                    <div class="flex flex-wrap items-center justify-between gap-sm">
                                        <div class="flex flex-wrap items-center gap-xs">
                                            @if ($entry->from_status)
                                                <x-item-status-pill :status="$entry->from_status" />
                                                <span class="text-text-muted text-xs" aria-hidden="true">→</span>
                                            @else
                                                <span class="font-metadata text-metadata text-text-secondary uppercase">Created in</span>
                                            @endif
                                            <x-item-status-pill :status="$entry->to_status" />
                                        </div>
                                        <span class="font-body text-xs text-text-secondary tabular-nums">
                                            {{ $entry->changed_at->format('M j, Y H:i') }}
                                        </span>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-sm font-body text-xs text-text-secondary">
                                        <span>By {{ $entry->changedBy?->name ?? 'Deleted user' }}</span>
                                        @if ($entry->note)
                                            <span>·</span>
                                            <span class="text-text-primary">{{ $entry->note }}</span>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </section>
            </div>

            <!-- Right Sidebar -->
            <aside class="flex flex-col gap-lg">
                <!-- Lifecycle Metrics -->
                <section class="bg-surface border border-border rounded-card p-lg shadow-[0_1px_2px_rgba(17,24,39,0.06)] flex flex-col gap-sm">
                    <h2 class="font-section text-section text-text-primary">Lifecycle</h2>
                    <dl class="divide-y divide-border text-body">
                        <div class="py-sm flex justify-between gap-sm">
                            <dt class="text-text-secondary">Age in status</dt>
                            <dd class="font-body text-body-medium text-text-primary tabular-nums">{{ $ageDays }} working {{ Str::plural('day', $ageDays) }}</dd>
                        </div>
                        <div class="py-sm flex justify-between gap-sm">
                            <dt class="text-text-secondary">Entered column</dt>
                            <dd class="text-text-primary tabular-nums">{{ $item->column_entered_at?->format('M j, H:i') ?? '—' }}</dd>
                        </div>
                        <div class="py-sm flex justify-between gap-sm">
                            <dt class="text-text-secondary">Started at</dt>
                            <dd class="text-text-primary tabular-nums">{{ $item->started_at?->format('M j, H:i') ?? '—' }}</dd>
                        </div>
                        <div class="py-sm flex justify-between gap-sm">
                            <dt class="text-text-secondary">Done at</dt>
                            <dd class="text-text-primary tabular-nums">{{ $item->done_at?->format('M j, H:i') ?? '—' }}</dd>
                        </div>
                        <div class="py-sm flex justify-between gap-sm">
                            <dt class="text-text-secondary">Reopened count</dt>
                            <dd class="font-body text-body-medium text-text-primary tabular-nums">{{ $item->reopened_count }}</dd>
                        </div>
                    </dl>
                </section>

                <!-- Blocked State Panel -->
                <section class="bg-surface border {{ $item->isBlocked() ? 'border-[#FECACA]' : 'border-border' }} rounded-card p-lg shadow-[0_1px_2px_rgba(17,24,39,0.06)] flex flex-col gap-md">
                    <div class="flex items-center justify-between gap-sm">
                        <h2 class="font-section text-section text-text-primary">Blocked State</h2>
                        @if ($item->isBlocked())
                            <span class="px-2 py-0.5 rounded-chip bg-[#FEE2E2] text-[#B91C1C] border border-[#FECACA] text-xs font-medium tabular-nums">
                                {{ $blockedDays }} {{ Str::plural('day', $blockedDays) }}
                            </span>
                        @endif
                    </div>

                    @if ($item->isBlocked())
                        <div class="p-sm rounded-control bg-[#FEE2E2] border border-[#FECACA] text-[#B91C1C] flex flex-col gap-xs">
                            <p class="font-body text-body-medium">{{ $item->blocked_reason }}</p>
                            <p class="font-body text-xs">
                                Owner: {{ $item->blockedOwner?->name ?? 'Unassigned' }} · Since {{ $item->blocked_since->format('M j, Y') }}
                            </p>
                        </div>
                    @else
                        <p class="font-body text-body text-text-secondary">Not currently blocked.</p>
                    @endif

                    @if ($canBlock && $item->status !== \App\Enums\BacklogItemStatus::Done)
                        <form method="POST" action="{{ route('projects.backlog.block', [$project, $item]) }}" class="flex flex-col gap-sm">
                            @csrf
                            <div>
                                <label for="blocked-reason" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Reason</label>
                                <input
                                    id="blocked-reason"
                                    name="blocked_reason"
                                    type="text"
                                    required
                                    value="{{ old('blocked_reason', $item->blocked_reason) }}"
                                    placeholder="e.g. Waiting on API contract"
                                    class="w-full rounded-control border-border focus:border-primary focus:ring-primary text-body"
                                >
                                <x-input-error :messages="$errors->get('blocked_reason')" class="mt-1" />
                            </div>

                            <div>
                                <label for="blocked-owner" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Blocked Owner</label>
                                <select id="blocked-owner" name="blocked_owner_id" required class="w-full rounded-control border-border focus:border-primary focus:ring-primary text-body">
                                    <option value="">Select owner...</option>
                                    @foreach ($members as $member)
                                        <option value="{{ $member->id }}" @selected(old('blocked_owner_id', $item->blocked_owner_id) == $member->id)>{{ $member->name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('blocked_owner_id')" class="mt-1" />
                            </div>

                            <div class="flex items-center gap-sm">
                                <button
                                    type="submit"
                                    class="h-[36px] flex-1 px-md rounded-control bg-danger hover:bg-[#B91C1C] font-body text-body-medium text-on-danger"
                                >
                                    {{ $item->isBlocked() ? 'Update Block' : 'Mark Blocked' }}
                                </button>
                            </div>
                        </form>

                        @if ($item->isBlocked())
                            <form method="POST" action="{{ route('projects.backlog.unblock', [$project, $item]) }}">
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="w-full h-[36px] px-md rounded-control border border-border-strong bg-surface hover:bg-surface-subtle font-body text-body-medium text-text-primary"
                                >
                                    Clear Block
                                </button>
                            </form>
                        @endif
                    @elseif ($item->status === \App\Enums\BacklogItemStatus::Done)
                        <p class="font-body text-xs text-text-secondary">Done items cannot be blocked.</p>
                    @endif
                </section>
            </aside>
        </div>
    </div>
</x-app-layout>

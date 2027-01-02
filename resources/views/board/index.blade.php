@php
    $canMove = ! $project->isDraft() && Auth::user()->can('moveOnBoard', [\App\Models\BacklogItem::class, $project]);
    $canConfigureWip = Auth::user()->can('configureWipLimits', [\App\Models\BacklogItem::class, $project]);
    $canBlock = Auth::user()->can('moveOnBoard', [\App\Models\BacklogItem::class, $project]);
    $moveUrl = route('projects.board.move', $project);
    $blockUrlTemplate = route('projects.backlog.block', [$project, '__ITEM__']);
    $unblockUrlTemplate = route('projects.backlog.unblock', [$project, '__ITEM__']);
@endphp

<x-app-layout>
    <div
        x-data="boardPage({
            moveUrl: @js($moveUrl),
            blockUrlTemplate: @js($blockUrlTemplate),
            unblockUrlTemplate: @js($unblockUrlTemplate),
            canMove: @js($canMove),
            summaries: @js($columnSummaries),
        })"
        class="max-w-[1440px] mx-auto p-lg flex flex-col gap-lg"
    >
        <!-- Breadcrumb -->
        <div class="flex items-center gap-sm font-body text-body text-text-secondary">
            <a href="{{ route('projects.index') }}" class="hover:text-text-primary">Projects</a>
            <span>/</span>
            <a href="{{ route('projects.show', $project) }}" class="font-task text-task-key hover:text-text-primary">{{ $project->key }}</a>
            <span>/</span>
            <span class="font-body text-body-medium text-text-primary">Board</span>
        </div>

        @if (session('status'))
            <div class="rounded-control bg-success-subtle px-md py-sm font-body text-body-medium text-success border border-border">
                {{ session('status') }}
            </div>
        @endif

        @if ($project->isDraft())
            <div class="rounded-control bg-warning-subtle px-md py-sm font-body text-body-medium text-warning-text border border-[#FDE68A] flex flex-wrap items-center justify-between gap-sm">
                <span>Project is a draft — board moves are disabled until the project is activated.</span>
                <a href="{{ route('projects.show', $project) }}" class="underline font-medium">Open Overview</a>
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
                            <span class="font-task text-task-key">{{ $project->key }}</span> · Board
                        </h1>
                        <x-profile-pill :profile="$project->profile" />
                        <x-status-pill :status="$project->status" />
                    </div>
                    <p class="font-body text-body text-text-secondary">
                        Drag cards across columns to update status, or use the quick status selector on each card. Age is shown in Mon–Fri working days.
                    </p>
                </div>

                @if ($canConfigureWip)
                    <button
                        type="button"
                        @click="showWipModal = true"
                        class="h-[36px] inline-flex items-center gap-xs px-md rounded-control border border-border-strong bg-surface hover:bg-surface-subtle font-body text-body-medium text-text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                    >
                        <span class="material-symbols-outlined text-body" aria-hidden="true">tune</span>
                        <span>WIP Limits</span>
                    </button>
                @else
                    <span class="relative group inline-flex">
                        <button
                            type="button"
                            disabled
                            aria-disabled="true"
                            aria-describedby="wip-tooltip"
                            class="h-[36px] inline-flex items-center gap-xs px-md rounded-control bg-surface-subtle text-text-muted border border-border font-body text-body-medium cursor-not-allowed"
                        >
                            <span class="material-symbols-outlined text-body" aria-hidden="true">tune</span>
                            <span>WIP Limits</span>
                        </button>
                        <span
                            id="wip-tooltip"
                            role="tooltip"
                            class="pointer-events-none opacity-0 group-hover:opacity-100 group-focus-within:opacity-100 transition-opacity duration-state-change absolute top-full right-0 mt-xs px-sm py-xs rounded-control bg-text-primary text-on-primary font-metadata text-metadata whitespace-nowrap shadow-[0_4px_12px_rgba(17,24,39,0.08)] z-10"
                        >
                            Admin or PM only
                        </span>
                    </span>
                @endif
            </div>

            @include('projects.partials.tab-bar', ['project' => $project, 'activeTab' => 'board'])
        </section>

        <!-- Compact Filter Strip -->
        <section class="bg-surface border border-border rounded-card p-md shadow-[0_1px_2px_rgba(17,24,39,0.06)]">
            <form method="GET" action="{{ route('projects.board.index', $project) }}" class="flex flex-wrap items-end gap-sm">
                <div>
                    <label for="board-type" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Type</label>
                    <select id="board-type" name="type" class="h-[36px] rounded-control border-border focus:border-primary focus:ring-primary text-body">
                        <option value="">All types</option>
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}" @selected($filters['type'] === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="board-assignee" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Assignee</label>
                    <select id="board-assignee" name="assignee_id" class="h-[36px] rounded-control border-border focus:border-primary focus:ring-primary text-body">
                        <option value="">Anyone</option>
                        <option value="unassigned" @selected($filters['assignee_id'] === 'unassigned')>Unassigned</option>
                        @foreach ($members as $member)
                            <option value="{{ $member->id }}" @selected($filters['assignee_id'] === (string) $member->id)>{{ $member->name }}</option>
                        @endforeach
                    </select>
                </div>

                <label class="h-[36px] inline-flex items-center gap-xs px-sm rounded-control border border-border bg-bg-page cursor-pointer">
                    <input type="checkbox" name="blocked" value="1" @checked($filters['blocked']) class="rounded border-border text-danger focus:ring-danger">
                    <span class="font-body text-body text-text-primary">Blocked only</span>
                </label>

                <button
                    type="submit"
                    class="h-[36px] px-md rounded-control border border-border-strong bg-surface hover:bg-surface-subtle font-body text-body-medium text-text-primary"
                >
                    Filter
                </button>

                @if ($filters['type'] !== '' || $filters['assignee_id'] !== '' || $filters['blocked'])
                    <a
                        href="{{ route('projects.board.index', $project) }}"
                        class="h-[36px] inline-flex items-center px-sm rounded-control font-body text-body text-text-secondary hover:text-text-primary"
                    >
                        Clear
                    </a>
                @endif
            </form>
        </section>

        <!-- Kanban Columns -->
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-md items-start">
            @foreach ($columns as $column)
                @php
                    $statusValue = $column->status->value;
                    $cards = $cardsByStatus->get($statusValue, collect());
                    $summary = $columnSummaries[$statusValue];
                @endphp
                <section
                    data-column="{{ $statusValue }}"
                    @dragover.prevent="onColumnDragOver($event, '{{ $statusValue }}')"
                    @dragleave="onColumnDragLeave('{{ $statusValue }}')"
                    @drop.prevent="onColumnDrop($event, '{{ $statusValue }}')"
                    :class="{
                        'border-[#DC2626] ring-1 ring-[#DC2626]/20': summaries['{{ $statusValue }}'].wip_state === 'over_limit',
                        'border-[#2563EB] bg-primary-subtle/30': dragOverColumn === '{{ $statusValue }}' && summaries['{{ $statusValue }}'].wip_state !== 'over_limit',
                        'border-border': dragOverColumn !== '{{ $statusValue }}' && summaries['{{ $statusValue }}'].wip_state !== 'over_limit',
                    }"
                    class="bg-surface-subtle border rounded-card p-sm flex flex-col gap-sm min-h-[280px] transition-colors duration-state-change"
                >
                    <!-- Column Header -->
                    <header class="px-xs py-xs flex items-center justify-between gap-sm">
                        <h2 class="font-section text-section text-text-primary">{{ $column->status->label() }}</h2>
                        <span
                            data-wip-chip="{{ $statusValue }}"
                            :class="{
                                'bg-[#DC2626] text-[#FFFFFF]': summaries['{{ $statusValue }}'].wip_state === 'over_limit',
                                'bg-[#FEF9C3] text-[#854D0E]': summaries['{{ $statusValue }}'].wip_state === 'at_limit',
                                'bg-[#F3F4F6] text-[#4B5563] border border-border': summaries['{{ $statusValue }}'].wip_state === 'under',
                            }"
                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-chip text-xs font-medium tabular-nums whitespace-nowrap"
                        >
                            <span x-text="wipLabel('{{ $statusValue }}')">
                                {{ $summary['count'] }}@if ($summary['wip_limit'] !== null) / {{ $summary['wip_limit'] }}@endif
                            </span>
                            <span
                                x-show="summaries['{{ $statusValue }}'].wip_state === 'over_limit'"
                                @if ($summary['wip_state'] !== 'over_limit') style="display: none;" @endif
                                class="uppercase tracking-wider text-[10px] font-semibold"
                            >OVER LIMIT</span>
                            <span
                                x-show="summaries['{{ $statusValue }}'].wip_state === 'at_limit'"
                                @if ($summary['wip_state'] !== 'at_limit') style="display: none;" @endif
                                class="uppercase tracking-wider text-[10px] font-semibold"
                            >AT LIMIT</span>
                        </span>
                    </header>

                    <!-- Card List -->
                    <div data-card-list="{{ $statusValue }}" class="flex flex-col gap-sm flex-1 min-h-[160px]">
                        @foreach ($cards as $card)
                            @php
                                $cardMetrics = $metrics->get($card->id, ['age_days' => 0, 'blocked_days' => 0]);
                                $initials = $card->assignee
                                    ? collect(explode(' ', trim($card->assignee->name)))
                                        ->filter()
                                        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                                        ->take(2)
                                        ->implode('')
                                    : null;
                            @endphp
                            <article
                                data-card-id="{{ $card->id }}"
                                data-card-status="{{ $statusValue }}"
                                @if ($canMove)
                                    draggable="true"
                                    @dragstart="onCardDragStart($event, {{ $card->id }}, '{{ $statusValue }}')"
                                    @dragover.prevent.stop="onCardDragOver($event, '{{ $statusValue }}')"
                                    @drop.prevent.stop="onCardDrop($event, '{{ $statusValue }}', {{ $card->id }})"
                                    @dragend="onCardDragEnd()"
                                @endif
                                :class="draggingCardId === {{ $card->id }} ? 'opacity-50' : ''"
                                class="bg-surface border {{ $card->isBlocked() ? 'border-[#FECACA]' : 'border-border' }} rounded-card p-md shadow-[0_1px_2px_rgba(17,24,39,0.06)] flex flex-col gap-sm {{ $canMove ? 'cursor-grab active:cursor-grabbing' : '' }}"
                            >
                                <div class="flex items-center justify-between gap-xs">
                                    <div class="flex items-center gap-xs min-w-0">
                                        <a href="{{ route('projects.backlog.show', [$project, $card]) }}" class="font-task text-task-key text-text-secondary hover:text-primary shrink-0">
                                            {{ $card->key }}
                                        </a>
                                        <x-type-pill :type="$card->type" />
                                    </div>
                                    @if ($card->story_points !== null)
                                        <span class="px-1.5 py-0.5 rounded-chip bg-surface-subtle text-neutral-text text-xs font-medium tabular-nums shrink-0" title="Story points">
                                            {{ $card->story_points }}pt
                                        </span>
                                    @endif
                                </div>

                                @if ($card->epic)
                                    <div>
                                        <a href="{{ route('projects.backlog.show', [$project, $card->epic]) }}" class="inline-flex items-center px-1.5 py-0.5 rounded-chip bg-[#EFF6FF] text-[#2563EB] font-task text-[11px] hover:underline">
                                            {{ $card->epic->key }}
                                        </a>
                                    </div>
                                @endif

                                <a href="{{ route('projects.backlog.show', [$project, $card]) }}" class="font-body text-body-medium text-text-primary hover:text-primary leading-snug">
                                    {{ $card->title }}
                                </a>

                                <div class="flex flex-wrap items-center gap-xs">
                                    @if ($card->isBlocked())
                                        <span
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-chip bg-[#FEE2E2] text-[#B91C1C] border border-[#FECACA] text-xs font-medium"
                                            title="Blocked: {{ $card->blocked_reason }} (Owner: {{ $card->blockedOwner?->name ?? 'Unassigned' }})"
                                        >
                                            Blocked {{ $cardMetrics['blocked_days'] }}d
                                        </span>
                                    @endif

                                    <span
                                        data-reopened-badge="{{ $card->id }}"
                                        @if (! $card->isReopened()) style="display: none;" @endif
                                        class="inline-flex items-center px-2 py-0.5 rounded-chip bg-[#FEF9C3] text-[#854D0E] text-xs font-medium"
                                    >
                                        Reopened ×<span data-reopened-count="{{ $card->id }}">{{ $card->reopened_count }}</span>
                                    </span>
                                </div>

                                @if ($card->isBlocked())
                                    <p class="font-body text-xs text-[#B91C1C] bg-[#FEE2E2]/60 rounded-chip px-2 py-1 leading-snug">
                                        {{ $card->blocked_reason }}
                                        @if ($card->blockedOwner)
                                            <span class="block text-[#B91C1C]/80">Owner: {{ $card->blockedOwner->name }}</span>
                                        @endif
                                    </p>
                                @endif

                                <footer class="pt-xs border-t border-border flex items-center justify-between gap-xs">
                                    <div class="flex items-center gap-xs min-w-0">
                                        @if ($card->assignee)
                                            <span
                                                class="w-[24px] h-[24px] rounded-pill bg-primary-subtle text-primary text-[11px] font-medium inline-flex items-center justify-center shrink-0"
                                                title="{{ $card->assignee->name }}"
                                            >
                                                {{ $initials }}
                                            </span>
                                        @else
                                            <span class="w-[24px] h-[24px] rounded-pill bg-surface-subtle text-text-muted text-[11px] inline-flex items-center justify-center shrink-0" title="Unassigned">?</span>
                                        @endif

                                        <span
                                            data-age-badge="{{ $card->id }}"
                                            class="font-body text-xs text-text-secondary tabular-nums whitespace-nowrap"
                                            title="Working days (Mon–Fri) in current status"
                                        >
                                            {{ $cardMetrics['age_days'] }}d
                                        </span>
                                    </div>

                                    <div class="flex items-center gap-xs">
                                        @if ($canBlock && $card->status !== \App\Enums\BacklogItemStatus::Done)
                                            <button
                                                type="button"
                                                data-block-button="{{ $card->id }}"
                                                @click="openBlockModal({{ $card->id }}, @js($card->key), @js($card->blocked_reason ?? ''), @js($card->blocked_owner_id), @js($card->isBlocked()))"
                                                class="p-1 rounded-chip text-text-muted hover:text-[#B91C1C] hover:bg-[#FEE2E2] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                                                title="{{ $card->isBlocked() ? 'Manage block' : 'Mark blocked' }}"
                                                aria-label="{{ $card->isBlocked() ? 'Manage block on ' . $card->key : 'Mark ' . $card->key . ' blocked' }}"
                                            >
                                                <span class="material-symbols-outlined text-base" aria-hidden="true">block</span>
                                            </button>
                                        @endif

                                        @if ($canMove)
                                            <select
                                                aria-label="Move {{ $card->key }} to status"
                                                @change="quickMoveCard({{ $card->id }}, $event.target.value, $event.target)"
                                                class="h-[26px] py-0 pl-1.5 pr-6 rounded-chip border-border text-[11px] text-text-secondary focus:border-primary focus:ring-primary"
                                            >
                                                @foreach ($statuses as $statusOption)
                                                    <option value="{{ $statusOption->value }}" @selected($statusOption->value === $statusValue)>{{ $statusOption->label() }}</option>
                                                @endforeach
                                            </select>
                                        @endif
                                    </div>
                                </footer>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>

        <!-- WIP Limits Modal -->
        @if ($canConfigureWip)
            <div
                x-show="showWipModal"
                x-cloak
                @keydown.escape.window="showWipModal = false"
                class="fixed inset-0 z-50 flex items-center justify-center p-md bg-text-primary/40"
                role="dialog"
                aria-modal="true"
                aria-labelledby="wip-modal-title"
            >
                <div
                    @click.outside="showWipModal = false"
                    class="w-full max-w-[440px] bg-surface border border-border rounded-card shadow-[0_12px_32px_rgba(17,24,39,0.10)] p-lg flex flex-col gap-md"
                >
                    <div class="flex items-center justify-between gap-sm">
                        <h2 id="wip-modal-title" class="font-section text-section text-text-primary">Configure WIP Limits</h2>
                        <button type="button" @click="showWipModal = false" class="w-lg h-lg rounded-control text-text-secondary hover:bg-surface-subtle flex items-center justify-center" aria-label="Close modal">
                            <span class="material-symbols-outlined text-section" aria-hidden="true">close</span>
                        </button>
                    </div>

                    <p class="font-body text-body text-text-secondary">
                        Leave a column blank for no WIP limit. Moving past a limit highlights the column in red without blocking flow.
                    </p>

                    <form method="POST" action="{{ route('projects.board.wip-limits.update', $project) }}" class="flex flex-col gap-sm">
                        @csrf
                        @method('PUT')

                        @foreach ($columns as $column)
                            <div class="flex items-center justify-between gap-md">
                                <label for="wip-{{ $column->status->value }}" class="font-body text-body-medium text-text-primary">{{ $column->status->label() }}</label>
                                <input
                                    id="wip-{{ $column->status->value }}"
                                    name="limits[{{ $column->status->value }}]"
                                    type="number"
                                    min="1"
                                    max="99"
                                    value="{{ old('limits.'.$column->status->value, $column->wip_limit) }}"
                                    placeholder="No limit"
                                    class="w-[120px] h-[36px] rounded-control border-border focus:border-primary focus:ring-primary text-body tabular-nums"
                                >
                            </div>
                        @endforeach

                        <div class="pt-sm border-t border-border flex items-center justify-end gap-sm">
                            <button type="button" @click="showWipModal = false" class="h-[36px] px-md rounded-control border border-border-strong bg-surface hover:bg-surface-subtle font-body text-body-medium text-text-primary">
                                Cancel
                            </button>
                            <button type="submit" class="h-[36px] px-md rounded-control bg-primary hover:bg-primary-hover font-body text-body-medium text-on-primary">
                                Save Limits
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        <!-- Block / Unblock Card Modal -->
        @if ($canBlock)
            <div
                x-show="blockModal.open"
                x-cloak
                @keydown.escape.window="blockModal.open = false"
                class="fixed inset-0 z-50 flex items-center justify-center p-md bg-text-primary/40"
                role="dialog"
                aria-modal="true"
                aria-labelledby="block-modal-title"
            >
                <div
                    @click.outside="blockModal.open = false"
                    class="w-full max-w-[440px] bg-surface border border-border rounded-card shadow-[0_12px_32px_rgba(17,24,39,0.10)] p-lg flex flex-col gap-md"
                >
                    <div class="flex items-center justify-between gap-sm">
                        <h2 id="block-modal-title" class="font-section text-section text-text-primary">
                            <span x-text="blockModal.isBlocked ? 'Manage Block · ' : 'Mark Blocked · '"></span>
                            <span class="font-task text-task-key" x-text="blockModal.key"></span>
                        </h2>
                        <button type="button" @click="blockModal.open = false" class="w-lg h-lg rounded-control text-text-secondary hover:bg-surface-subtle flex items-center justify-center" aria-label="Close modal">
                            <span class="material-symbols-outlined text-section" aria-hidden="true">close</span>
                        </button>
                    </div>

                    <form :action="blockFormAction()" method="POST" class="flex flex-col gap-sm">
                        @csrf
                        <div>
                            <label for="modal-blocked-reason" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Reason *</label>
                            <input
                                id="modal-blocked-reason"
                                name="blocked_reason"
                                type="text"
                                required
                                x-model="blockModal.reason"
                                placeholder="e.g. Waiting on external vendor sign-off"
                                class="w-full rounded-control border-border focus:border-primary focus:ring-primary text-body"
                            >
                        </div>

                        <div>
                            <label for="modal-blocked-owner" class="block font-metadata text-metadata uppercase text-text-secondary mb-xs">Owner *</label>
                            <select
                                id="modal-blocked-owner"
                                name="blocked_owner_id"
                                required
                                x-model="blockModal.ownerId"
                                class="w-full rounded-control border-border focus:border-primary focus:ring-primary text-body"
                            >
                                <option value="">Select owner...</option>
                                @foreach ($members as $member)
                                    <option value="{{ $member->id }}">{{ $member->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="pt-sm border-t border-border flex items-center justify-between gap-sm">
                            <div>
                                <button
                                    type="button"
                                    x-show="blockModal.isBlocked"
                                    @click="submitUnblock()"
                                    class="h-[36px] px-md rounded-control border border-border-strong bg-surface hover:bg-surface-subtle font-body text-body-medium text-text-primary"
                                >
                                    Clear Block
                                </button>
                            </div>
                            <div class="flex items-center gap-sm">
                                <button type="button" @click="blockModal.open = false" class="h-[36px] px-md rounded-control border border-border-strong bg-surface hover:bg-surface-subtle font-body text-body-medium text-text-primary">
                                    Cancel
                                </button>
                                <button type="submit" class="h-[36px] px-md rounded-control bg-danger hover:bg-[#B91C1C] font-body text-body-medium text-on-danger">
                                    Save Block
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>

    <script>
        function boardPage({ moveUrl, blockUrlTemplate, unblockUrlTemplate, canMove, summaries }) {
            return {
                moveUrl,
                blockUrlTemplate,
                unblockUrlTemplate,
                canMove,
                summaries,
                showWipModal: false,
                draggingCardId: null,
                dragFromStatus: null,
                dragOverColumn: null,
                toast: { visible: false, message: '', type: 'info', timer: null },
                blockModal: { open: false, itemId: null, key: '', reason: '', ownerId: '', isBlocked: false },

                wipLabel(status) {
                    const s = this.summaries[status];
                    if (!s) return '0';
                    return s.wip_limit !== null ? `${s.count} / ${s.wip_limit}` : String(s.count);
                },

                showToast(message, type = 'info') {
                    this.toast.message = message;
                    this.toast.type = type;
                    this.toast.visible = true;
                    clearTimeout(this.toast.timer);
                    this.toast.timer = setTimeout(() => { this.toast.visible = false; }, 2800);
                },

                openBlockModal(itemId, key, reason, ownerId, isBlocked) {
                    this.blockModal = {
                        open: true,
                        itemId,
                        key,
                        reason: reason || '',
                        ownerId: ownerId ? String(ownerId) : '',
                        isBlocked: Boolean(isBlocked),
                    };
                },

                blockFormAction() {
                    if (!this.blockModal.itemId) return '#';
                    return this.blockUrlTemplate.replace('__ITEM__', String(this.blockModal.itemId));
                },

                async submitUnblock() {
                    if (!this.blockModal.itemId) return;
                    const url = this.unblockUrlTemplate.replace('__ITEM__', String(this.blockModal.itemId));
                    const response = await fetch(url, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                    });
                    if (response.ok) {
                        window.location.reload();
                    } else {
                        this.showToast('Could not clear block.', 'danger');
                    }
                },

                onCardDragStart(event, cardId, fromStatus) {
                    if (!this.canMove) return;
                    this.draggingCardId = cardId;
                    this.dragFromStatus = fromStatus;
                    event.dataTransfer.effectAllowed = 'move';
                    event.dataTransfer.setData('text/plain', String(cardId));
                },

                onCardDragOver(event, status) {
                    if (!this.canMove || this.draggingCardId === null) return;
                    this.dragOverColumn = status;
                    event.dataTransfer.dropEffect = 'move';
                },

                onColumnDragOver(event, status) {
                    if (!this.canMove || this.draggingCardId === null) return;
                    this.dragOverColumn = status;
                    event.dataTransfer.dropEffect = 'move';
                },

                onColumnDragLeave(status) {
                    if (this.dragOverColumn === status) {
                        this.dragOverColumn = null;
                    }
                },

                onCardDragEnd() {
                    this.draggingCardId = null;
                    this.dragFromStatus = null;
                    this.dragOverColumn = null;
                },

                async onCardDrop(event, targetStatus, targetCardId) {
                    if (!this.canMove || this.draggingCardId === null) return;
                    const cardEl = document.querySelector(`[data-card-id="${this.draggingCardId}"]`);
                    const targetEl = document.querySelector(`[data-card-id="${targetCardId}"]`);
                    if (!cardEl || !targetEl || cardEl === targetEl) {
                        this.onCardDragEnd();
                        return;
                    }
                    const prevParent = cardEl.parentElement;
                    const prevNextSibling = cardEl.nextElementSibling;
                    const prevStatus = cardEl.dataset.cardStatus;

                    targetEl.before(cardEl);
                    cardEl.dataset.cardStatus = targetStatus;

                    await this.persistMove(this.draggingCardId, targetStatus, cardEl, prevParent, prevNextSibling, prevStatus);
                    this.onCardDragEnd();
                },

                async onColumnDrop(event, targetStatus) {
                    if (!this.canMove || this.draggingCardId === null) return;
                    const cardEl = document.querySelector(`[data-card-id="${this.draggingCardId}"]`);
                    const listEl = document.querySelector(`[data-card-list="${targetStatus}"]`);
                    if (!cardEl || !listEl) {
                        this.onCardDragEnd();
                        return;
                    }
                    const prevParent = cardEl.parentElement;
                    const prevNextSibling = cardEl.nextElementSibling;
                    const prevStatus = cardEl.dataset.cardStatus;

                    listEl.appendChild(cardEl);
                    cardEl.dataset.cardStatus = targetStatus;

                    await this.persistMove(this.draggingCardId, targetStatus, cardEl, prevParent, prevNextSibling, prevStatus);
                    this.onCardDragEnd();
                },

                async quickMoveCard(cardId, targetStatus, selectEl) {
                    if (!this.canMove) return;
                    const cardEl = document.querySelector(`[data-card-id="${cardId}"]`);
                    const listEl = document.querySelector(`[data-card-list="${targetStatus}"]`);
                    if (!cardEl || !listEl) return;

                    const prevParent = cardEl.parentElement;
                    const prevNextSibling = cardEl.nextElementSibling;
                    const prevStatus = cardEl.dataset.cardStatus;

                    if (prevStatus === targetStatus) return;

                    listEl.appendChild(cardEl);
                    cardEl.dataset.cardStatus = targetStatus;

                    const ok = await this.persistMove(cardId, targetStatus, cardEl, prevParent, prevNextSibling, prevStatus);
                    if (!ok && selectEl) {
                        selectEl.value = prevStatus;
                    }
                },

                async persistMove(cardId, targetStatus, cardEl, prevParent, prevNextSibling, prevStatus) {
                    const listEl = document.querySelector(`[data-card-list="${targetStatus}"]`);
                    const orderedIds = Array.from(listEl.querySelectorAll('[data-card-id]'))
                        .map((el) => Number(el.dataset.cardId));

                    try {
                        const response = await fetch(this.moveUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            },
                            body: JSON.stringify({
                                item_id: cardId,
                                status: targetStatus,
                                ordered_ids: orderedIds,
                            }),
                        });

                        const data = await response.json();

                        if (!response.ok) {
                            throw new Error(data.message || 'Move failed');
                        }

                        if (data.columns) {
                            this.summaries = data.columns;
                        }

                        if (data.item) {
                            const ageEl = document.querySelector(`[data-age-badge="${data.item.id}"]`);
                            if (ageEl) {
                                ageEl.textContent = `${data.item.age_days}d`;
                            }

                            const reopenedBadge = document.querySelector(`[data-reopened-badge="${data.item.id}"]`);
                            const reopenedCount = document.querySelector(`[data-reopened-count="${data.item.id}"]`);
                            if (reopenedBadge && reopenedCount) {
                                reopenedCount.textContent = String(data.item.reopened_count);
                                reopenedBadge.style.display = data.item.reopened_count > 0 ? '' : 'none';
                            }

                            const selectEl = cardEl.querySelector('select');
                            if (selectEl) {
                                selectEl.value = data.item.status;
                            }

                            const blockBtn = cardEl.querySelector('[data-block-button]');
                            if (blockBtn) {
                                blockBtn.style.display = data.item.status === 'done' ? 'none' : '';
                            }
                        }

                        const msg = prevStatus !== targetStatus
                            ? `Moved ${data.item.key} to ${data.item.status_label}.`
                            : `Reordered ${data.item.key}.`;
                        this.showToast(msg, 'success');
                        return true;
                    } catch (err) {
                        if (prevNextSibling && prevNextSibling.parentElement === prevParent) {
                            prevParent.insertBefore(cardEl, prevNextSibling);
                        } else {
                            prevParent.appendChild(cardEl);
                        }
                        cardEl.dataset.cardStatus = prevStatus;
                        this.showToast(err.message || 'Could not move card. Reverted.', 'danger');
                        return false;
                    }
                },
            };
        }
    </script>
</x-app-layout>

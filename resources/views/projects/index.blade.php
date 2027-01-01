<x-app-layout>
    <div class="max-w-[1040px] mx-auto p-lg flex flex-col gap-lg">
        <div class="flex flex-wrap items-start justify-between gap-md">
            <div>
                <h1 class="font-title text-page-title text-text-primary">Projects</h1>
                <p class="mt-xs font-body text-body text-text-secondary">
                    Developers and QA see only projects they belong to.
                </p>
            </div>

            @can('create', \App\Models\Project::class)
                <a
                    href="{{ route('projects.create') }}"
                    class="h-[40px] inline-flex items-center justify-center gap-xs px-md rounded-control bg-primary hover:bg-primary-hover font-body text-body-medium text-on-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-hover focus-visible:ring-offset-2 transition-colors duration-state-change ease-state-change"
                >
                    <span class="material-symbols-outlined text-body" aria-hidden="true">add</span>
                    <span>New project</span>
                </a>
            @else
                <span class="relative group inline-flex">
                    <button
                        type="button"
                        disabled
                        aria-disabled="true"
                        aria-describedby="new-project-tooltip"
                        class="h-[40px] inline-flex items-center justify-center gap-xs px-md rounded-control bg-[#93C5FD] text-on-primary font-body text-body-medium cursor-not-allowed"
                    >
                        <span class="material-symbols-outlined text-body" aria-hidden="true">add</span>
                        <span>New project</span>
                    </button>
                    <span
                        id="new-project-tooltip"
                        role="tooltip"
                        class="pointer-events-none opacity-0 group-hover:opacity-100 group-focus-within:opacity-100 transition-opacity duration-state-change ease-state-change absolute top-full right-0 mt-xs px-sm py-xs rounded-control bg-text-primary text-on-primary font-metadata text-metadata whitespace-nowrap shadow-[0_4px_12px_rgba(17,24,39,0.08)] z-10"
                    >
                        Admin or PM only
                    </span>
                </span>
            @endcan
        </div>

        @if (session('status'))
            <div class="rounded-control bg-success-subtle px-md py-sm font-body text-body-medium text-success border border-border">
                {{ session('status') }}
            </div>
        @endif

        @if ($projects->isEmpty())
            <section class="bg-surface border border-dashed border-border-strong rounded-card p-2xl flex flex-col items-center justify-center text-center gap-sm">
                <p class="font-body text-body text-text-secondary">No projects yet.</p>
            </section>
        @else
            <section
                @scroll="$dispatch('close-row-menus')"
                class="relative w-full bg-surface border border-border rounded-card shadow-[0_1px_2px_rgba(17,24,39,0.06)] overflow-x-auto"
            >
                <table class="w-full border-collapse text-left">
                    <thead class="bg-surface-subtle border-b border-border">
                        <tr class="h-12">
                            <th scope="col" class="px-md font-metadata text-metadata uppercase text-neutral-text">Key</th>
                            <th scope="col" class="px-md font-metadata text-metadata uppercase text-neutral-text">Name</th>
                            <th scope="col" class="px-md font-metadata text-metadata uppercase text-neutral-text">Profile</th>
                            <th scope="col" class="px-md font-metadata text-metadata uppercase text-neutral-text">Status</th>
                            <th scope="col" class="px-md font-metadata text-metadata uppercase text-neutral-text">Team</th>
                            <th scope="col" class="px-md font-metadata text-metadata uppercase text-neutral-text">Duration</th>
                            <th scope="col" class="px-md font-metadata text-metadata uppercase text-neutral-text">Criticality</th>
                            <th scope="col" class="px-md font-metadata text-metadata uppercase text-neutral-text">Owner</th>
                            <th scope="col" class="px-md font-metadata text-metadata uppercase text-neutral-text text-right"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($projects as $project)
                            <tr class="group h-12 hover:bg-bg-page transition-colors duration-state-change ease-state-change">
                                <td class="px-md font-task text-task-key text-text-secondary whitespace-nowrap">
                                    {{ $project->key }}
                                </td>
                                <td class="px-md font-body text-body-medium text-text-primary">
                                    <a href="{{ route('projects.show', $project) }}" class="hover:text-primary focus:outline-none focus:underline">
                                        {{ $project->name }}
                                    </a>
                                </td>
                                <td class="px-md">
                                    <x-profile-pill :profile="$project->profile" />
                                </td>
                                <td class="px-md">
                                    <x-status-pill :status="$project->status" />
                                </td>
                                <td class="px-md font-body text-body text-text-primary tabular-nums whitespace-nowrap">
                                    {{ $project->team_size }}
                                </td>
                                <td class="px-md font-body text-body text-text-primary tabular-nums whitespace-nowrap">
                                    {{ $project->duration_weeks }}w
                                </td>
                                <td class="px-md">
                                    <span class="inline-flex items-center px-sm py-0.5 rounded-chip font-metadata text-metadata {{ $project->criticality->badgeClasses() }}">
                                        {{ $project->criticality->label() }}
                                    </span>
                                </td>
                                <td class="px-md font-body text-body text-text-secondary whitespace-nowrap">
                                    {{ $project->owner?->name ?? '—' }}
                                </td>
                                <td class="px-md text-right">
                                    <div
                                        x-data="{
                                            menuOpen: false,
                                            menuTop: 0,
                                            menuRight: 0,
                                            toggleMenu() {
                                                if (this.menuOpen) {
                                                    this.menuOpen = false;
                                                    return;
                                                }
                                                const rect = this.$refs.menuTrigger.getBoundingClientRect();
                                                this.menuTop = rect.bottom + 4;
                                                this.menuRight = window.innerWidth - rect.right;
                                                this.menuOpen = true;
                                            }
                                        }"
                                        @click.outside="menuOpen = false"
                                        @keydown.escape.window="menuOpen = false"
                                        @scroll.window="menuOpen = false"
                                        @resize.window="menuOpen = false"
                                        @close-row-menus.window="menuOpen = false"
                                        class="relative inline-block"
                                    >
                                        <button
                                            type="button"
                                            x-ref="menuTrigger"
                                            @click="toggleMenu()"
                                            aria-label="Project actions"
                                            :aria-expanded="menuOpen.toString()"
                                            :class="menuOpen ? 'opacity-100 text-text-primary bg-surface-subtle' : 'opacity-100 md:opacity-0 md:group-hover:opacity-100 md:focus:opacity-100 text-text-secondary hover:bg-surface-subtle'"
                                            class="w-lg h-lg rounded-control inline-flex items-center justify-center transition-opacity duration-state-change ease-state-change"
                                        >
                                            <span class="material-symbols-outlined text-section" aria-hidden="true">more_horiz</span>
                                        </button>

                                        <div
                                            x-show="menuOpen"
                                            x-cloak
                                            role="menu"
                                            :style="`top: ${menuTop}px; right: ${menuRight}px;`"
                                            class="fixed w-[160px] bg-surface border border-border rounded-card shadow-md p-xs z-40 text-left"
                                        >
                                            @can('update', $project)
                                                <a
                                                    href="{{ route('projects.edit', $project) }}"
                                                    role="menuitem"
                                                    class="w-full h-[32px] px-sm rounded-control hover:bg-surface-subtle text-text-primary font-body text-body flex items-center text-left"
                                                >
                                                    Edit project
                                                </a>
                                            @else
                                                <div class="relative group/edit">
                                                    <button
                                                        type="button"
                                                        role="menuitem"
                                                        disabled
                                                        aria-disabled="true"
                                                        aria-describedby="edit-row-tip-{{ $project->id }}"
                                                        class="w-full h-[32px] px-sm rounded-control text-text-muted cursor-not-allowed font-body text-body flex items-center text-left"
                                                    >
                                                        Edit project
                                                    </button>
                                                    <div
                                                        id="edit-row-tip-{{ $project->id }}"
                                                        role="tooltip"
                                                        class="pointer-events-none opacity-0 group-hover/edit:opacity-100 group-focus-within/edit:opacity-100 transition-opacity duration-state-change ease-state-change absolute bottom-full right-0 mb-xs px-sm py-xs rounded-control bg-text-primary text-on-primary font-metadata text-metadata whitespace-nowrap shadow-sm z-50"
                                                    >
                                                        Admin or PM only
                                                    </div>
                                                </div>
                                            @endcan
                                            <div class="border-t border-border my-xs" role="separator"></div>
                                            @can('delete', $project)
                                                <button
                                                    type="button"
                                                    role="menuitem"
                                                    @click="menuOpen = false; $dispatch('open-delete-project', {
                                                        key: @js($project->key),
                                                        meta: @js($project->name . ' · ' . $project->profile->label() . ' · ' . $project->status->label()),
                                                        url: @js(route('projects.destroy', $project)),
                                                    })"
                                                    class="w-full h-[32px] px-sm rounded-control hover:bg-danger-subtle text-danger-text font-body text-body flex items-center text-left"
                                                >
                                                    Delete project
                                                </button>
                                            @else
                                                <div class="relative group/delete">
                                                    <button
                                                        type="button"
                                                        role="menuitem"
                                                        disabled
                                                        aria-disabled="true"
                                                        aria-describedby="delete-row-tip-{{ $project->id }}"
                                                        class="w-full h-[32px] px-sm rounded-control text-text-muted cursor-not-allowed font-body text-body flex items-center text-left"
                                                    >
                                                        Delete project
                                                    </button>
                                                    <div
                                                        id="delete-row-tip-{{ $project->id }}"
                                                        role="tooltip"
                                                        class="pointer-events-none opacity-0 group-hover/delete:opacity-100 group-focus-within/delete:opacity-100 transition-opacity duration-state-change ease-state-change absolute bottom-full right-0 mb-xs px-sm py-xs rounded-control bg-text-primary text-on-primary font-metadata text-metadata whitespace-nowrap shadow-sm z-30"
                                                    >
                                                        Admin only
                                                    </div>
                                                </div>
                                            @endcan
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        @endif

        @include('projects.partials.delete-project-modal')
    </div>
</x-app-layout>

<section class="bg-surface border border-danger/30 rounded-card p-lg shadow-[0_1px_2px_rgba(17,24,39,0.06)]">
    <h2 class="font-section text-section text-danger-text">Danger zone</h2>
    <p class="mt-xs font-body text-body text-text-secondary">
        Deleting this project permanently removes its backlog items, sprints, bugs, and history. This action cannot be undone.
    </p>
    <div class="mt-md flex justify-end">
        @can('delete', $project)
            <button
                type="button"
                @click="$dispatch('open-delete-project', {
                    key: @js($project->key),
                    meta: @js($project->name . ' · ' . $project->profile->label() . ' · ' . $project->status->label()),
                    url: @js(route('projects.destroy', $project)),
                })"
                class="bg-danger text-white hover:bg-danger/90 h-[36px] px-md rounded-control font-body text-body-medium flex items-center gap-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger focus-visible:ring-offset-2 transition-colors duration-state-change ease-state-change"
            >
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">delete</span>
                <span>Delete project</span>
            </button>
        @else
            <div class="relative group inline-flex flex-col items-end">
                <button
                    type="button"
                    disabled
                    aria-disabled="true"
                    aria-describedby="delete-project-admin-only-tip"
                    class="bg-danger/50 text-white h-[36px] px-md rounded-control font-body text-body-medium flex items-center gap-xs cursor-not-allowed"
                >
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">delete</span>
                    <span>Delete project</span>
                </button>
                <div
                    id="delete-project-admin-only-tip"
                    role="tooltip"
                    class="pointer-events-none opacity-0 group-hover:opacity-100 group-focus-within:opacity-100 transition-opacity duration-state-change ease-state-change absolute top-full right-0 mt-xs px-sm py-xs rounded-control bg-text-primary text-on-primary font-metadata text-metadata whitespace-nowrap shadow-[0_4px_12px_rgba(17,24,39,0.08)] z-10"
                >
                    Admin only
                </div>
            </div>
        @endcan
    </div>
</section>

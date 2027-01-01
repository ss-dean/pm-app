<div
    x-data="{
        open: false,
        projectKey: '',
        projectMeta: '',
        actionUrl: '',
        confirmKey: '',
        openDeleteModal(key, meta, url) {
            this.projectKey = key;
            this.projectMeta = meta;
            this.actionUrl = url;
            this.confirmKey = '';
            this.open = true;
            this.$nextTick(() => this.$refs.confirmInput?.focus());
        },
        closeDeleteModal() {
            this.open = false;
            this.confirmKey = '';
        },
        get canConfirm() {
            return this.projectKey !== '' && this.confirmKey === this.projectKey;
        }
    }"
    @open-delete-project.window="openDeleteModal($event.detail.key, $event.detail.meta, $event.detail.url)"
    @keydown.escape.window="if (open) closeDeleteModal()"
>
    <div
        x-show="open"
        x-cloak
        class="fixed inset-0 z-50 bg-[rgba(17,24,39,0.45)] flex items-center justify-center p-lg"
    >
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="delete-project-title"
            @click.outside="closeDeleteModal()"
            class="w-[440px] max-w-full bg-surface border border-border rounded-card shadow-lg overflow-hidden flex flex-col"
        >
            <form method="POST" :action="actionUrl">
                @csrf
                @method('DELETE')
                <input type="hidden" name="confirm_key" :value="confirmKey" />

                <div class="p-lg flex flex-col gap-md">
                    <div class="flex items-start gap-md">
                        <div class="w-xl h-xl rounded-pill bg-danger-subtle text-danger flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-section" aria-hidden="true">delete</span>
                        </div>
                        <div class="flex flex-col gap-xs">
                            <h2 id="delete-project-title" class="font-section text-section text-text-primary">
                                Delete <span x-text="projectKey"></span>?
                            </h2>
                            <p class="font-body text-body text-text-secondary" x-text="projectMeta"></p>
                        </div>
                    </div>

                    <div id="delete-project-consequence" class="bg-danger-subtle border border-danger/30 rounded-control p-md flex flex-col gap-sm">
                        <p class="font-body text-body-medium text-danger-text">
                            This will permanently delete:
                        </p>
                        <ul class="list-disc pl-md flex flex-col gap-xs font-body text-body text-danger-text">
                            <li>The project and its settings</li>
                            <li>All backlog items and status history</li>
                            <li>All sprints and their state</li>
                            <li>All bug reports and notifications</li>
                            <li>All member assignments on this project</li>
                        </ul>
                        <p class="font-body text-body-medium text-danger-text">
                            This action cannot be undone.
                        </p>
                    </div>

                    <div class="flex flex-col gap-xs">
                        <label for="delete-confirm-key" class="font-metadata text-metadata uppercase text-text-secondary">
                            Type <span class="font-task" x-text="projectKey"></span> to confirm
                        </label>
                        <div class="relative">
                            <input
                                id="delete-confirm-key"
                                x-ref="confirmInput"
                                type="text"
                                x-model="confirmKey"
                                :placeholder="projectKey"
                                autocomplete="off"
                                aria-describedby="delete-project-consequence"
                                class="w-full h-[36px] pl-sm pr-xl rounded-control border border-border bg-surface font-task text-task-key text-text-primary placeholder:text-text-muted focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary"
                            />
                            <span
                                x-show="canConfirm"
                                x-cloak
                                class="material-symbols-outlined text-body text-success absolute right-sm top-1/2 -translate-y-1/2 pointer-events-none"
                                aria-hidden="true"
                            >check_circle</span>
                        </div>
                    </div>
                </div>

                <footer class="border-t border-border bg-bg-page p-lg flex items-center justify-end gap-sm">
                    <button
                        type="button"
                        @click="closeDeleteModal()"
                        class="h-[36px] px-md rounded-control bg-surface border border-border-strong text-text-primary hover:bg-surface-subtle font-body text-body-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        :disabled="!canConfirm"
                        :aria-disabled="!canConfirm"
                        :class="canConfirm ? 'bg-danger hover:bg-danger/90 cursor-pointer' : 'bg-danger/50 cursor-not-allowed'"
                        class="h-[36px] px-md rounded-control text-white font-body text-body-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger focus-visible:ring-offset-2 transition-colors duration-state-change ease-state-change"
                    >
                        Delete project
                    </button>
                </footer>
            </form>
        </div>
    </div>
</div>

<x-guest-layout :wide="true">
    <!-- Hero -->
    <section class="bg-bg-page pt-[96px] pb-[80px] px-lg">
        <div class="max-w-[1120px] mx-auto flex flex-col items-center text-center">
            <h1 class="text-5xl leading-tight font-bold tracking-tight text-text-primary max-w-[720px]">
                Ship projects<br>without the chaos.
            </h1>
            <p class="mt-md text-lg leading-relaxed font-normal text-text-secondary max-w-[640px]">
                Plan sprints, track bugs, and keep every project on schedule.
            </p>
            <div class="mt-lg flex flex-wrap items-center justify-center gap-3">
                <a
                    href="{{ route('register') }}"
                    class="h-[40px] px-md rounded-control bg-primary hover:bg-primary-hover text-on-primary font-body text-body-medium inline-flex items-center justify-center whitespace-nowrap transition-colors duration-state-change ease-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-hover focus-visible:ring-offset-2"
                >
                    Get started — it's free
                </a>
                <a
                    href="{{ route('login') }}"
                    class="h-[40px] px-md rounded-control border border-border bg-surface hover:bg-surface-subtle text-text-primary font-body text-body-medium inline-flex items-center justify-center whitespace-nowrap transition-colors duration-state-change ease-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                >
                    Sign in
                </a>
            </div>
        </div>
    </section>

    <!-- Features -->
    <section class="py-[80px] px-lg">
        <div class="max-w-[1120px] mx-auto flex flex-col gap-xl">
            <div class="max-w-[640px]">
                <h2 class="text-[32px] leading-tight font-semibold tracking-tight text-text-primary">
                    Everything you need, nothing you don't
                </h2>
                <p class="mt-sm text-base leading-normal font-normal text-text-secondary">
                    Focused workflows from backlog to release, without bloated configuration.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-lg">
                <!-- 1. Project profiles -->
                <article class="bg-surface border border-border rounded-card p-lg flex flex-col">
                    <div class="w-[40px] h-[40px] rounded-card bg-primary-subtle text-primary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">tune</span>
                    </div>
                    <h3 class="mt-[12px] text-lg leading-snug font-semibold text-text-primary">Project profiles</h3>
                    <p class="mt-sm font-body text-body text-text-secondary leading-relaxed">
                        Formal, Lite, or Standard — the system suggests the right process for each project.
                    </p>
                </article>

                <!-- 2. Backlog & board -->
                <article class="bg-surface border border-border rounded-card p-lg flex flex-col">
                    <div class="w-[40px] h-[40px] rounded-card bg-primary-subtle text-primary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">view_kanban</span>
                    </div>
                    <h3 class="mt-[12px] text-lg leading-snug font-semibold text-text-primary">Backlog &amp; board</h3>
                    <p class="mt-sm font-body text-body text-text-secondary leading-relaxed">
                        Epics, stories, tasks, and bugs with drag-and-drop ordering and WIP-limited boards.
                    </p>
                </article>

                <!-- 3. Sprints -->
                <article class="bg-surface border border-border rounded-card p-lg flex flex-col">
                    <div class="w-[40px] h-[40px] rounded-card bg-primary-subtle text-primary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">sprint</span>
                    </div>
                    <h3 class="mt-[12px] text-lg leading-snug font-semibold text-text-primary">Sprints</h3>
                    <p class="mt-sm font-body text-body text-text-secondary leading-relaxed">
                        Plan, start, and complete sprints with a built-in checklist and capacity guard.
                    </p>
                </article>

                <!-- 4. Bug routing -->
                <article class="bg-surface border border-border rounded-card p-lg flex flex-col">
                    <div class="w-[40px] h-[40px] rounded-card bg-primary-subtle text-primary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">bug_report</span>
                    </div>
                    <h3 class="mt-[12px] text-lg leading-snug font-semibold text-text-primary">Bug routing</h3>
                    <p class="mt-sm font-body text-body text-text-secondary leading-relaxed">
                        S1 bugs wake the whole team; low-severity ones land in the triage queue.
                    </p>
                </article>

                <!-- 5. Working-day metrics -->
                <article class="bg-surface border border-border rounded-card p-lg flex flex-col">
                    <div class="w-[40px] h-[40px] rounded-card bg-primary-subtle text-primary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">schedule</span>
                    </div>
                    <h3 class="mt-[12px] text-lg leading-snug font-semibold text-text-primary">Working-day metrics</h3>
                    <p class="mt-sm font-body text-body text-text-secondary leading-relaxed">
                        Card age, blocked days, and reopened count — measured in working days, not calendar days.
                    </p>
                </article>

                <!-- 6. Reports -->
                <article class="bg-surface border border-border rounded-card p-lg flex flex-col">
                    <div class="w-[40px] h-[40px] rounded-card bg-primary-subtle text-primary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">monitoring</span>
                    </div>
                    <h3 class="mt-[12px] text-lg leading-snug font-semibold text-text-primary">Reports</h3>
                    <p class="mt-sm font-body text-body text-text-secondary leading-relaxed">
                        Burndown, velocity, and attention feed — no dashboards you'll never open.
                    </p>
                </article>
            </div>
        </div>
    </section>

    <!-- Final CTA -->
    <section class="py-[96px] px-lg">
        <div class="max-w-[720px] mx-auto flex flex-col items-center text-center">
            <h2 class="text-[32px] leading-tight font-semibold tracking-tight text-text-primary">
                Ready to try it?
            </h2>
            <p class="mt-sm text-base leading-normal font-normal text-text-secondary">
                Set up your first project in under 5 minutes.
            </p>
            <div class="mt-lg flex flex-wrap items-center justify-center gap-3">
                <a
                    href="{{ route('register') }}"
                    class="h-[40px] px-md rounded-control bg-primary hover:bg-primary-hover text-on-primary font-body text-body-medium inline-flex items-center justify-center whitespace-nowrap transition-colors duration-state-change ease-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-hover focus-visible:ring-offset-2"
                >
                    Get started
                </a>
                <a
                    href="{{ route('login') }}"
                    class="h-[40px] px-md rounded-control border border-border bg-surface hover:bg-surface-subtle text-text-primary font-body text-body-medium inline-flex items-center justify-center whitespace-nowrap transition-colors duration-state-change ease-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                >
                    Sign in
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-surface-subtle py-[64px] px-lg">
        <div class="max-w-[1120px] mx-auto pt-lg border-t border-border flex flex-wrap items-center justify-between gap-md">
            <span class="font-metadata text-metadata font-normal text-neutral-text">© 2026 Nexus</span>
            <nav aria-label="Footer" class="flex items-center gap-lg flex-wrap">
                <a href="#docs" class="font-body text-body text-neutral-text hover:text-text-primary transition-colors duration-state-change">Docs</a>
                <a href="#github" class="font-body text-body text-neutral-text hover:text-text-primary transition-colors duration-state-change">GitHub</a>
                <a href="#contact" class="font-body text-body text-neutral-text hover:text-text-primary transition-colors duration-state-change">Contact</a>
                <a href="#privacy" class="font-body text-body text-neutral-text hover:text-text-primary transition-colors duration-state-change">Privacy</a>
            </nav>
        </div>
    </footer>
</x-guest-layout>

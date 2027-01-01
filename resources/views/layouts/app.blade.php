<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Nexus') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500&family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
        <style>.material-symbols-outlined, .material-symbols-rounded, .material-symbols-sharp, .material-icons { display: inline-block; width: 1em; height: 1em; line-height: 1 !important; box-sizing: content-box; overflow: hidden; white-space: nowrap; direction: ltr; vertical-align: middle; } [hidden] { display: none !important; }</style>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-body antialiased bg-bg-page text-text-primary">
        @php
            $user = Auth::user();
            $currentRoute = Route::currentRouteName();
            $isProjectsActive = in_array($currentRoute, ['projects.index', 'projects.create', 'projects.show', 'projects.edit'], true);
            $isBoardActive = $currentRoute === 'projects.board.index';
            $isBacklogActive = str_starts_with((string) $currentRoute, 'projects.backlog.');
            $isSprintsActive = $currentRoute === 'projects.sprints';
            $initials = collect(explode(' ', trim($user->name)))
                ->filter()
                ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                ->take(2)
                ->implode('');
            $roleLabel = match ($user->role) {
                \App\Models\User::ROLE_ADMIN => 'Admin',
                \App\Models\User::ROLE_PM => 'PM',
                \App\Models\User::ROLE_PRODUCT_OWNER => 'PO',
                \App\Models\User::ROLE_DEVELOPER => 'Developer',
                \App\Models\User::ROLE_QA => 'QA',
                default => ucfirst(str_replace('_', ' ', (string) $user->role)),
            };
            $rolePillClasses = match ($user->role) {
                \App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_PM => 'bg-primary-subtle text-primary',
                \App\Models\User::ROLE_PRODUCT_OWNER => 'bg-teal-subtle text-teal-text',
                default => 'bg-surface-subtle text-neutral-text',
            };
            $showSprintsItem = $currentProject === null || ! $currentProject->profile->hidesSprints();
            $pageHeading = match (true) {
                $currentRoute === 'profile.edit' => 'Profile',
                str_starts_with((string) $currentRoute, 'projects.') => 'Projects',
                default => 'Nexus',
            };
        @endphp

        <div x-data="{ sidebarOpen: false }" class="min-h-screen flex bg-bg-page">
            <!-- Mobile sidebar backdrop -->
            <div
                x-show="sidebarOpen"
                x-cloak
                @click="sidebarOpen = false"
                class="fixed inset-0 z-30 bg-text-primary/30 lg:hidden"
                aria-hidden="true"
            ></div>

            <!-- Left Sidebar (240px) -->
            <aside
                :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
                class="fixed inset-y-0 left-0 z-40 w-[240px] shrink-0 bg-surface border-r border-border flex flex-col justify-between transition-transform duration-surface-enter ease-surface-enter lg:static lg:min-h-screen"
                aria-label="Sidebar"
            >
                <div class="flex flex-col">
                    <!-- Brand header -->
                    <div class="h-[56px] px-md flex items-center justify-between gap-sm border-b border-border shrink-0">
                        <a href="{{ route('projects.index') }}" class="flex items-center gap-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 rounded-control">
                            <span class="w-lg h-lg rounded-control bg-primary flex items-center justify-center text-on-primary shrink-0">
                                <span class="material-symbols-outlined text-body" aria-hidden="true">deployed_code</span>
                            </span>
                            <span class="font-section text-section text-text-primary">Nexus</span>
                        </a>
                        <button
                            type="button"
                            @click="sidebarOpen = false"
                            class="lg:hidden w-lg h-lg rounded-control text-text-secondary hover:bg-surface-subtle flex items-center justify-center focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                            aria-label="Close navigation"
                        >
                            <span class="material-symbols-outlined text-section" aria-hidden="true">close</span>
                        </button>
                    </div>

                    <!-- Primary navigation -->
                    <nav aria-label="Primary" class="p-sm flex flex-col gap-xs">
                        <a
                            href="{{ route('projects.index') }}"
                            @if ($isProjectsActive) aria-current="page" @endif
                            class="h-[40px] px-md rounded-control flex items-center gap-sm font-body text-body-medium transition-colors duration-state-change ease-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary {{ $isProjectsActive ? 'bg-primary-subtle text-primary' : 'text-text-secondary hover:bg-surface-subtle hover:text-text-primary' }}"
                        >
                            <span class="material-symbols-outlined text-section" aria-hidden="true">folder</span>
                            <span>Projects</span>
                        </a>

                        @if ($currentProject !== null)
                            <a
                                href="{{ route('projects.board.index', $currentProject) }}"
                                @if ($isBoardActive) aria-current="page" @endif
                                class="h-[40px] px-md rounded-control flex items-center gap-sm font-body text-body-medium transition-colors duration-state-change ease-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary {{ $isBoardActive ? 'bg-primary-subtle text-primary' : 'text-text-secondary hover:bg-surface-subtle hover:text-text-primary' }}"
                            >
                                <span class="material-symbols-outlined text-section" aria-hidden="true">view_kanban</span>
                                <span>Board</span>
                            </a>

                            <a
                                href="{{ route('projects.backlog.index', $currentProject) }}"
                                @if ($isBacklogActive) aria-current="page" @endif
                                class="h-[40px] px-md rounded-control flex items-center gap-sm font-body text-body-medium transition-colors duration-state-change ease-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary {{ $isBacklogActive ? 'bg-primary-subtle text-primary' : 'text-text-secondary hover:bg-surface-subtle hover:text-text-primary' }}"
                            >
                                <span class="material-symbols-outlined text-section" aria-hidden="true">format_list_bulleted</span>
                                <span>Backlog</span>
                            </a>
                        @else
                            <span
                                aria-disabled="true"
                                title="Select a project to open board"
                                class="h-[40px] px-md rounded-control flex items-center justify-between text-text-secondary opacity-60 cursor-not-allowed font-body text-body-medium"
                            >
                                <span class="flex items-center gap-sm">
                                    <span class="material-symbols-outlined text-section" aria-hidden="true">view_kanban</span>
                                    <span>Board</span>
                                </span>
                            </span>

                            <span
                                aria-disabled="true"
                                title="Select a project to open backlog"
                                class="h-[40px] px-md rounded-control flex items-center justify-between text-text-secondary opacity-60 cursor-not-allowed font-body text-body-medium"
                            >
                                <span class="flex items-center gap-sm">
                                    <span class="material-symbols-outlined text-section" aria-hidden="true">format_list_bulleted</span>
                                    <span>Backlog</span>
                                </span>
                            </span>
                        @endif

                        @if ($showSprintsItem)
                            @if ($currentProject !== null)
                                <a
                                    href="{{ route('projects.sprints', $currentProject) }}"
                                    @if ($isSprintsActive) aria-current="page" @endif
                                    class="h-[40px] px-md rounded-control flex items-center gap-sm font-body text-body-medium transition-colors duration-state-change ease-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary {{ $isSprintsActive ? 'bg-primary-subtle text-primary' : 'text-text-secondary hover:bg-surface-subtle hover:text-text-primary' }}"
                                >
                                    <span class="material-symbols-outlined text-section" aria-hidden="true">sprint</span>
                                    <span>Sprints</span>
                                </a>
                            @else
                                <span
                                    aria-disabled="true"
                                    title="Select a project to open sprints"
                                    class="h-[40px] px-md rounded-control flex items-center justify-between text-text-secondary font-body text-body-medium cursor-not-allowed"
                                >
                                    <span class="flex items-center gap-sm">
                                        <span class="material-symbols-outlined text-section" aria-hidden="true">sprint</span>
                                        <span>Sprints</span>
                                    </span>
                                </span>
                            @endif
                        @endif

                        <span
                            aria-disabled="true"
                            title="Coming in Week 2"
                            class="h-[40px] px-md rounded-control flex items-center justify-between text-text-secondary opacity-60 cursor-not-allowed font-body text-body-medium"
                        >
                            <span class="flex items-center gap-sm">
                                <span class="material-symbols-outlined text-section" aria-hidden="true">bug_report</span>
                                <span>Bugs</span>
                            </span>
                            <span class="px-xs py-0.5 rounded-chip bg-surface-subtle text-neutral-text text-[10px] font-medium uppercase tracking-wider">Soon</span>
                        </span>

                        <span
                            aria-disabled="true"
                            title="Coming in Week 3 (G2 Attention Feed)"
                            class="h-[40px] px-md rounded-control flex items-center justify-between text-text-secondary opacity-60 cursor-not-allowed font-body text-body-medium"
                        >
                            <span class="flex items-center gap-sm">
                                <span class="material-symbols-outlined text-section" aria-hidden="true">extension</span>
                                <span>Extension</span>
                            </span>
                            <span class="px-xs py-0.5 rounded-chip bg-surface-subtle text-neutral-text text-[10px] font-medium uppercase tracking-wider">Soon</span>
                        </span>

                        <span
                            aria-disabled="true"
                            title="Coming in Week 3"
                            class="h-[40px] px-md rounded-control flex items-center justify-between text-text-secondary opacity-60 cursor-not-allowed font-body text-body-medium"
                        >
                            <span class="flex items-center gap-sm">
                                <span class="material-symbols-outlined text-section" aria-hidden="true">notifications</span>
                                <span>Notifications</span>
                            </span>
                            <span class="px-xs py-0.5 rounded-chip bg-surface-subtle text-neutral-text text-[10px] font-medium uppercase tracking-wider">Soon</span>
                        </span>

                        <span
                            aria-disabled="true"
                            title="Coming in Week 2"
                            class="h-[40px] px-md rounded-control flex items-center justify-between text-text-secondary opacity-60 cursor-not-allowed font-body text-body-medium"
                        >
                            <span class="flex items-center gap-sm">
                                <span class="material-symbols-outlined text-section" aria-hidden="true">group</span>
                                <span>Members</span>
                            </span>
                            <span class="px-xs py-0.5 rounded-chip bg-surface-subtle text-neutral-text text-[10px] font-medium uppercase tracking-wider">Soon</span>
                        </span>
                    </nav>
                </div>

                <!-- Bottom-left Role Pill + Avatar Menu -->
                <div class="p-md border-t border-border flex flex-col gap-sm">
                    <div class="flex items-center gap-sm min-w-0">
                        <span class="w-xl h-xl rounded-pill bg-primary-subtle text-primary font-metadata text-metadata flex items-center justify-center shrink-0">
                            {{ $initials }}
                        </span>
                        <div class="flex flex-col min-w-0">
                            <span class="font-body text-body-medium text-text-primary truncate">{{ $user->name }}</span>
                            <span class="w-fit px-sm py-0.5 rounded-pill font-metadata text-metadata uppercase {{ $rolePillClasses }}">
                                {{ $roleLabel }}
                            </span>
                        </div>
                    </div>
                    <div class="flex items-center gap-md pt-xs border-t border-border">
                        <a
                            href="{{ route('profile.edit') }}"
                            @if ($currentRoute === 'profile.edit') aria-current="page" @endif
                            class="font-metadata text-metadata uppercase transition-colors duration-state-change {{ $currentRoute === 'profile.edit' ? 'text-primary' : 'text-text-secondary hover:text-text-primary' }}"
                        >
                            Profile
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="inline">
                            @csrf
                            <button
                                type="submit"
                                class="font-metadata text-metadata uppercase text-danger-text hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary rounded-chip"
                            >
                                Logout
                            </button>
                        </form>
                    </div>
                </div>
            </aside>

            <!-- Main Column -->
            <div class="flex-1 min-w-0 flex flex-col">
                <!-- Top Bar (56px) -->
                <header class="h-[56px] bg-surface border-b border-border px-md lg:px-lg flex items-center justify-between gap-md shrink-0">
                    <div class="flex items-center gap-sm min-w-0">
                        <button
                            type="button"
                            @click="sidebarOpen = true"
                            class="lg:hidden w-xl h-xl rounded-control text-text-secondary hover:bg-surface-subtle flex items-center justify-center shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                            aria-label="Open navigation"
                        >
                            <span class="material-symbols-outlined text-section" aria-hidden="true">menu</span>
                        </button>

                        @if ($currentProject !== null)
                            <div class="flex items-center gap-sm min-w-0">
                                <a
                                    href="{{ route('projects.index') }}"
                                    class="hidden sm:inline-flex items-center gap-xs font-body text-body-medium text-text-secondary hover:text-text-primary whitespace-nowrap transition-colors duration-state-change"
                                >
                                    <span class="material-symbols-outlined text-body" aria-hidden="true">arrow_back</span>
                                    <span>Projects</span>
                                </a>
                                <span class="hidden sm:inline text-text-secondary" aria-hidden="true">/</span>
                                <span class="font-task text-task-key text-text-secondary shrink-0">{{ $currentProject->key }}</span>
                                <span class="font-section text-section text-text-primary truncate">{{ $currentProject->name }}</span>
                                <span class="hidden md:inline-flex items-center gap-xs shrink-0">
                                    <x-profile-pill :profile="$currentProject->profile" />
                                    <x-status-pill :status="$currentProject->status" />
                                </span>
                            </div>
                        @elseif (isset($header))
                            <div class="min-w-0 truncate">
                                {{ $header }}
                            </div>
                        @else
                            <span class="font-section text-section text-text-primary truncate">{{ $pageHeading }}</span>
                        @endif
                    </div>

                    <div class="flex items-center gap-sm shrink-0">
                        <button
                            type="button"
                            disabled
                            aria-disabled="true"
                            title="Notifications — coming soon"
                            aria-label="Notifications (coming soon)"
                            class="w-xl h-xl rounded-control border border-border bg-surface text-text-muted cursor-not-allowed flex items-center justify-center"
                        >
                            <span class="material-symbols-outlined text-section" aria-hidden="true">notifications</span>
                        </button>

                        <x-dropdown align="right" width="48">
                            <x-slot name="trigger">
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-sm h-[36px] px-sm rounded-control border border-border bg-surface hover:bg-surface-subtle text-text-primary transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                                >
                                    <span class="w-lg h-lg rounded-pill bg-primary-subtle text-primary font-metadata text-metadata flex items-center justify-center shrink-0">
                                        {{ $initials }}
                                    </span>
                                    <span class="hidden sm:inline font-body text-body-medium text-text-primary max-w-[140px] truncate">{{ $user->name }}</span>
                                    <span class="material-symbols-outlined text-body text-text-secondary" aria-hidden="true">expand_more</span>
                                </button>
                            </x-slot>

                            <x-slot name="content">
                                <div class="px-4 py-2 border-b border-border">
                                    <p class="font-body text-body-medium text-text-primary truncate">{{ $user->name }}</p>
                                    <span class="mt-xs inline-flex px-sm py-0.5 rounded-pill font-metadata text-metadata uppercase {{ $rolePillClasses }}">
                                        {{ $roleLabel }}
                                    </span>
                                </div>

                                <x-dropdown-link :href="route('profile.edit')">
                                    {{ __('Profile') }}
                                </x-dropdown-link>

                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <x-dropdown-link
                                        :href="route('logout')"
                                        onclick="event.preventDefault(); this.closest('form').submit();"
                                    >
                                        {{ __('Log Out') }}
                                    </x-dropdown-link>
                                </form>
                            </x-slot>
                        </x-dropdown>
                    </div>
                </header>

                <!-- Page Content -->
                <main class="flex-1 min-w-0">
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>

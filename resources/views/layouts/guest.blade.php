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
    <body class="bg-bg-page text-text-primary font-body antialiased flex flex-col min-h-screen">
        <!-- Sticky 64px top bar -->
        <header class="sticky top-0 z-30 h-[64px] bg-surface border-b border-border shrink-0">
            <div class="max-w-[1120px] h-full mx-auto px-lg flex items-center justify-between gap-md">
                <a href="{{ route('landing') }}" class="flex items-center gap-sm whitespace-nowrap rounded-control focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2">
                    <span class="w-lg h-lg rounded-control bg-primary flex items-center justify-center text-on-primary shrink-0">
                        <span class="material-symbols-outlined text-body" aria-hidden="true">deployed_code</span>
                    </span>
                    <span class="font-section text-section font-bold text-text-primary">Nexus</span>
                </a>

                <nav aria-label="Authentication" class="flex items-center gap-3">
                    <a
                        href="{{ route('login') }}"
                        class="h-[36px] px-md rounded-control text-text-primary hover:bg-surface-subtle font-body text-body-medium inline-flex items-center justify-center whitespace-nowrap transition-colors duration-state-change ease-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                    >
                        Sign in
                    </a>
                    @if (Route::has('register'))
                        <a
                            href="{{ route('register') }}"
                            class="h-[36px] px-md rounded-control bg-primary hover:bg-primary-hover text-on-primary font-body text-body-medium inline-flex items-center justify-center whitespace-nowrap transition-colors duration-state-change ease-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-hover focus-visible:ring-offset-2"
                        >
                            Sign up
                        </a>
                    @endif
                </nav>
            </div>
        </header>

        @if ($wide ?? false)
            <main class="flex-1">
                {{ $slot }}
            </main>
        @else
            <main class="flex-1 flex items-center justify-center px-md py-xl">
                <section class="w-full max-w-[400px] bg-surface border border-border rounded-card p-lg shadow-[0_1px_2px_rgba(17,24,39,0.06)]">
                    {{ $slot }}
                </section>
            </main>
        @endif
    </body>
</html>

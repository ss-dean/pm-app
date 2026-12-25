<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="space-y-1">
            <div class="flex items-center gap-2 text-sm text-text-secondary">
                <a href="{{ route('projects.index') }}" class="hover:text-text-primary">Projects</a>
                <span>/</span>
                <span class="text-text-primary font-medium">New project</span>
            </div>
            <h1 class="text-2xl font-semibold tracking-tight text-text-primary">Create project</h1>
            <p class="text-sm text-text-secondary">
                Define project scope and governance inputs to compute the recommended delivery profile.
            </p>
        </div>

        <form method="POST" action="{{ route('projects.store') }}">
            @csrf
            @include('projects.partials.form', [
                'mode' => 'create',
                'project' => null,
                'suggestion' => $suggestion,
            ])
        </form>
    </div>
</x-app-layout>

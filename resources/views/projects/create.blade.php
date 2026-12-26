<x-app-layout>
    <div class="max-w-[1040px] mx-auto p-lg flex flex-col gap-lg">
        <div class="flex flex-col gap-xs">
            <div class="flex items-center gap-sm font-body text-body text-text-secondary">
                <a href="{{ route('projects.index') }}" class="hover:text-text-primary">Projects</a>
                <span>/</span>
                <span class="font-body text-body-medium text-text-primary">New project</span>
            </div>
            <h1 class="font-title text-page-title text-text-primary">Create project</h1>
            <p class="font-body text-body text-text-secondary">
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

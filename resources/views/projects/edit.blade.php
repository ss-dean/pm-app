<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="space-y-1">
            <div class="flex items-center gap-2 text-sm text-text-secondary">
                <a href="{{ route('projects.index') }}" class="hover:text-text-primary">Projects</a>
                <span>/</span>
                <a href="{{ route('projects.show', $project) }}" class="hover:text-text-primary font-mono text-xs">{{ $project->key }}</a>
                <span>/</span>
                <span class="text-text-primary font-medium">Edit</span>
            </div>
            <h1 class="text-2xl font-semibold tracking-tight text-text-primary">Edit project</h1>
            <p class="text-sm text-text-secondary">
                Update project details and delivery profile. The project key is fixed after creation.
            </p>
        </div>

        <form method="POST" action="{{ route('projects.update', $project) }}">
            @csrf
            @method('PUT')
            @include('projects.partials.form', [
                'mode' => 'edit',
                'project' => $project,
                'suggestion' => $suggestion,
            ])
        </form>
    </div>
</x-app-layout>

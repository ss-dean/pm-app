<x-app-layout>
    <div class="max-w-[1040px] mx-auto p-lg flex flex-col gap-lg">
        <div class="flex flex-col gap-xs">
            <div class="flex items-center gap-sm font-body text-body text-text-secondary">
                <a href="{{ route('projects.index') }}" class="hover:text-text-primary">Projects</a>
                <span>/</span>
                <a href="{{ route('projects.show', $project) }}" class="hover:text-text-primary font-task text-task-key">{{ $project->key }}</a>
                <span>/</span>
                <span class="font-body text-body-medium text-text-primary">Edit</span>
            </div>
            <h1 class="font-title text-page-title text-text-primary">Edit project</h1>
            <p class="font-body text-body text-text-secondary">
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

        @include('projects.partials.danger-zone', ['project' => $project])
        @include('projects.partials.delete-project-modal')
    </div>
</x-app-layout>

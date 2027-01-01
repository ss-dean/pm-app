<?php

namespace App\Http\Requests;

use App\Enums\BacklogItemPriority;
use App\Enums\BacklogItemStatus;
use App\Enums\BacklogItemType;
use App\Models\BacklogItem;
use App\Models\Project;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBacklogItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project
            && ($this->user()?->can('create', [BacklogItem::class, $project]) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Project $project */
        $project = $this->route('project');

        return [
            'type' => ['required', Rule::enum(BacklogItemType::class)],
            'epic_id' => [
                'nullable',
                'integer',
                Rule::exists('backlog_items', 'id')
                    ->where('project_id', $project->id)
                    ->where('type', BacklogItemType::Epic->value),
            ],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'acceptance_criteria' => ['nullable', 'string'],
            'story_points' => ['nullable', 'integer', 'min:0', 'max:100'],
            'priority' => ['required', Rule::enum(BacklogItemPriority::class)],
            'assignee_id' => [
                'nullable',
                'integer',
                Rule::exists('project_user', 'user_id')
                    ->where('project_id', $project->id),
            ],
            'status' => ['nullable', Rule::enum(BacklogItemStatus::class)],
        ];
    }
}

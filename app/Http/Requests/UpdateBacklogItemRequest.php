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
use Illuminate\Validation\Validator;

class UpdateBacklogItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $item = $this->route('backlogItem');

        return $item instanceof BacklogItem
            && ($this->user()?->can('update', $item) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Project $project */
        $project = $this->route('project');
        /** @var BacklogItem $item */
        $item = $this->route('backlogItem');

        return [
            'type' => ['required', Rule::enum(BacklogItemType::class)],
            'epic_id' => [
                'nullable',
                'integer',
                Rule::notIn([$item->id]),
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
            'status_note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var Project $project */
            $project = $this->route('project');
            /** @var BacklogItem $item */
            $item = $this->route('backlogItem');
            $requestedType = $this->input('type');
            $requestedStatus = $this->input('status');

            if (
                $item->isEpic()
                && $requestedType !== BacklogItemType::Epic->value
                && $item->children()->exists()
            ) {
                $validator->errors()->add(
                    'type',
                    'Cannot change an Epic to another type while it still has child items.',
                );
            }

            if (
                $project->isDraft()
                && $this->filled('status')
                && $requestedStatus !== BacklogItemStatus::Todo->value
            ) {
                $validator->errors()->add(
                    'status',
                    'Project is a draft — activate the project to move cards.',
                );
            }
        });
    }
}

<?php

namespace App\Http\Requests;

use App\Enums\BacklogItemStatus;
use App\Models\BacklogItem;
use App\Models\Project;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MoveBoardCardRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project
            && ($this->user()?->can('moveOnBoard', [BacklogItem::class, $project]) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Project $project */
        $project = $this->route('project');

        return [
            'item_id' => [
                'required',
                'integer',
                Rule::exists('backlog_items', 'id')->where('project_id', $project->id),
            ],
            'status' => ['required', Rule::enum(BacklogItemStatus::class)],
            'ordered_ids' => ['sometimes', 'array'],
            'ordered_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('backlog_items', 'id')->where('project_id', $project->id),
            ],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}

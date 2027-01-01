<?php

namespace App\Http\Requests;

use App\Models\BacklogItem;
use App\Models\Project;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateWipLimitsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project
            && ($this->user()?->can('configureWipLimits', [BacklogItem::class, $project]) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'limits' => ['required', 'array'],
            'limits.todo' => ['nullable', 'integer', 'min:1', 'max:99'],
            'limits.in_progress' => ['nullable', 'integer', 'min:1', 'max:99'],
            'limits.review' => ['nullable', 'integer', 'min:1', 'max:99'],
            'limits.done' => ['nullable', 'integer', 'min:1', 'max:99'],
        ];
    }
}

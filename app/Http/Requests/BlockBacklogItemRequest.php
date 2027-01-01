<?php

namespace App\Http\Requests;

use App\Models\BacklogItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BlockBacklogItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $item = $this->route('backlogItem');

        return $item instanceof BacklogItem
            && ($this->user()?->can('block', $item) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var BacklogItem $item */
        $item = $this->route('backlogItem');

        return [
            'blocked_reason' => ['required', 'string', 'max:255'],
            'blocked_owner_id' => [
                'required',
                'integer',
                Rule::exists('project_user', 'user_id')
                    ->where('project_id', $item->project_id),
            ],
        ];
    }
}

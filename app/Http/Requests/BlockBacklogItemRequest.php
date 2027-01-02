<?php

namespace App\Http\Requests;

use App\Enums\BacklogItemStatus;
use App\Models\BacklogItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var BacklogItem $item */
                $item = $this->route('backlogItem');

                if ($item->status === BacklogItemStatus::Done) {
                    $validator->errors()->add('status', 'Done items cannot be blocked.');
                }
            },
        ];
    }
}

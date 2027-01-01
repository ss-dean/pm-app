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
        return [
            'blocked_reason' => ['required', 'string', 'max:255'],
            'blocked_owner_id' => ['required', 'integer', Rule::exists('users', 'id')],
        ];
    }
}

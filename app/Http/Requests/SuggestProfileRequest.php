<?php

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SuggestProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Project::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'team_size' => ['required', 'integer', 'min:1', 'max:50'],
            'duration_weeks' => ['required', 'integer', 'min:1', 'max:52'],
            'external_customer' => ['sometimes', 'boolean'],
            'has_signed_contract' => ['sometimes', 'boolean'],
            'criticality' => ['required', 'in:low,medium,high'],
        ];
    }
}

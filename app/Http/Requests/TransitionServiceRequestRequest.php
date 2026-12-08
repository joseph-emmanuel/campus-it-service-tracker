<?php

namespace App\Http\Requests;

use App\Enums\RequestState;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Checks only the shape of a transition request. Whether the transition is
 * allowed, and whether a note is required, is decided by the lifecycle service.
 */
class TransitionServiceRequestRequest extends FormRequest
{
    /**
     * The user must at least be able to see the request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('view', $this->route('serviceRequest')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'state' => ['required', Rule::enum(RequestState::class)],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'state.required' => 'Please choose the new state.',
            'state.enum' => 'Please choose a valid state.',
        ];
    }
}

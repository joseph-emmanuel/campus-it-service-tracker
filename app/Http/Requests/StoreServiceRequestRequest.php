<?php

namespace App\Http\Requests;

use App\Enums\RequestCategory;
use App\Enums\RequestPriority;
use App\Models\ServiceRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreServiceRequestRequest extends FormRequest
{
    /**
     * Only requesters may submit requests (see ServiceRequestPolicy::create).
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', ServiceRequest::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'category' => ['required', Rule::enum(RequestCategory::class)],
            'priority' => ['required', Rule::enum(RequestPriority::class)],
        ];
    }

    /**
     * Clear messages for the enum fields, which otherwise say "The selected category is invalid."
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category.required' => 'Please choose a category.',
            'category.enum' => 'Please choose a valid category.',
            'priority.required' => 'Please choose a priority.',
            'priority.enum' => 'Please choose a valid priority.',
        ];
    }
}

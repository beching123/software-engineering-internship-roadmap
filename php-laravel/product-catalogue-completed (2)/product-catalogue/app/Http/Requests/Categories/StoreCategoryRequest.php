<?php

namespace App\Http\Requests\Categories;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            // Same character rule as CategoryService::normalizeName(), so the form
            // shows a friendly message before the service ever has to refuse the name.
            'name' => ['required', 'string', 'max:100', "regex:/^[\\p{L}\\p{N} &'()-]+$/u"],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Please enter a category name.',
            'name.max' => 'The category name cannot be longer than 100 characters.',
            'name.regex' => 'Use only letters, numbers, spaces, apostrophes, brackets, & and hyphens.',
        ];
    }
}

<?php

namespace App\Http\Requests\Products;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the "Add product" form on the server.
 * Laravel runs this automatically before the controller method is called;
 * if a rule fails the visitor is redirected back with the error messages.
 */
class StoreProductRequest extends FormRequest
{
    /** Only a signed-in administrator may submit product forms (routes are also behind the auth middleware). */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999', 'decimal:0,2'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Please enter a product name.',
            'name.max' => 'The product name cannot be longer than 150 characters.',
            'price.required' => 'Please enter a price.',
            'price.numeric' => 'The price must be a number, for example 24.99.',
            'price.min' => 'The price cannot be negative.',
            'price.decimal' => 'The price can have at most 2 decimal places.',
            'category_id.required' => 'Please choose a category.',
            'category_id.exists' => 'The selected category no longer exists.',
            'image.required' => 'Please upload a product image.',
            'image.image' => 'The file must be an image.',
            'image.mimes' => 'Only JPG, PNG and WEBP images are allowed.',
            'image.max' => 'The image is too large. The maximum size is 2 MB.',
            'image.uploaded' => 'The image could not be uploaded. It may be larger than the server allows.',
        ];
    }
}

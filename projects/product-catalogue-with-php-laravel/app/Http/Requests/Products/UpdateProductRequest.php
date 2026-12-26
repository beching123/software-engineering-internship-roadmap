<?php

namespace App\Http\Requests\Products;

/**
 * Same rules as creating a product, except the image is optional:
 * leaving it empty keeps the current picture.
 */
class UpdateProductRequest extends StoreProductRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }
}

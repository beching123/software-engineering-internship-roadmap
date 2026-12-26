<?php

namespace App\DTOs;

use App\Models\Product;
use Illuminate\Http\UploadedFile;

class ProductRequestDTO
{
    public function __construct(
        public string $name,
        public string $description,
        public string $price,
        public int $categoryId,
        public ?UploadedFile $image = null
    ) {}

    public static function fromProduct(Product $product): self
    {
        return new self(
            $product->name,
            $product->description,
            (string) $product->price,
            $product->category_id,
            null
        );
    }
}

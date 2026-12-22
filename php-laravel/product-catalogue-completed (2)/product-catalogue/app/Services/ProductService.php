<?php

namespace App\Services;

use App\DTOs\ProductRequestDTO;
use App\Exceptions\ProductNotCreatedException;
use App\Exceptions\ProductNotFoundException;
use App\Exceptions\ProductUpdateException;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ProductService
{
    public function __construct(
        private Product $productModel,
        private ImageStorageService $imageStorageService
    ) {}

    public function createProduct(ProductRequestDTO $dto): int
    {
        $imagePath = $this->imageStorageService->storeImage(
            $dto->image,
            $dto->categoryId
        );

        try {
            return DB::transaction(function () use ($dto, $imagePath) {
                return $this->productModel->create([
                    'name' => $dto->name,
                    'description' => $dto->description,
                    'price' => $dto->price,
                    'category_id' => $dto->categoryId,
                    'image_path' => $imagePath,
                ])->id;
            });
        } catch (\Throwable $ex) {
            try {
                $this->imageStorageService->deleteImage($imagePath);
            } catch (\Throwable $cleanupException) {
                report($cleanupException);
            }

            throw new ProductNotCreatedException(
                "The product could not be saved.",
                0,
                $ex
            );
        }
    }

    public function getProductById(int $id): Product
    {
        if ($id <= 0) {
            throw new InvalidArgumentException("Invalid product ID.");
        }

        return $this->productModel->with('category')->find($id)
            ?? throw new ProductNotFoundException("Product not found.");
    }

    public function getAllProduct(): Collection
    {
        return $this->productModel->all();
    }

    public function searchProductByText(string $text): Collection
    {
        if (blank($text)) {
            return $this->productModel->all();
        }

        return $this->productModel
            ->where('name', 'LIKE', '%' . trim($text) . '%')
            ->get();
    }

    /**
     * One page of products, optionally filtered by name and/or category.
     * Used by both the public shop and the admin product list.
     */
    public function paginate(
        ?string $search = null,
        ?int $categoryId = null,
        ?int $perPage = null
    ): LengthAwarePaginator {
        $query = $this->productModel->newQuery()->with('category');

        $search = trim((string) $search);

        if ($search !== '') {
            // Case-insensitive "contains" search that behaves the same on SQLite, MySQL and PostgreSQL.
            // ! is used as the escape character so that a typed % or _ is searched for literally.
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($search));
            $query->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", ['%' . $escaped . '%']);
        }

        if ($categoryId !== null && $categoryId > 0) {
            $query->where('category_id', $categoryId);
        }

        return $query
            ->orderByDesc('id')
            ->paginate($perPage ?? config('catalogue.per_page'))
            ->withQueryString();
    }

    /** The newest products (home page and dashboard). */
    public function getLatest(int $limit): Collection
    {
        return $this->productModel->with('category')->orderByDesc('id')->limit($limit)->get();
    }

    /** Other products from the same category as $product. */
    public function getRelated(Product $product, int $limit = 4): Collection
    {
        return $this->productModel
            ->with('category')
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /** Headline numbers for the admin dashboard and the storefront. */
    public function getStats(): array
    {
        return [
            'total' => $this->productModel->count(),
            'average_price' => (float) $this->productModel->avg('price'),
            'lowest_price' => (float) $this->productModel->min('price'),
        ];
    }

    public function updateProduct(int $id, ProductRequestDTO $dto): bool
    {
        if ($id <= 0) {
            throw new InvalidArgumentException("Invalid product ID.");
        }

        $existingProduct = $this->getProductById($id);

        $oldImagePath = $existingProduct->image_path;
        $newImagePath = $oldImagePath;

        $uploadedNewImage = $dto->image !== null;
        $movedExistingImage = false;

        if ($uploadedNewImage) {
            $newImagePath = $this->imageStorageService->storeImage(
                $dto->image,
                $dto->categoryId
            );
        } elseif ((int) $existingProduct->category_id !== $dto->categoryId) {
            $newImagePath = $this->imageStorageService->moveImage(
                $oldImagePath,
                $dto->categoryId
            );

            $movedExistingImage = true;
        }

        try {
            $updated = DB::transaction(function () use (
                $existingProduct,
                $dto,
                $newImagePath
            ) {
                return $existingProduct->update([
                    'name' => $dto->name,
                    'description' => $dto->description,
                    'price' => $dto->price,
                    'image_path' => $newImagePath,
                    'category_id' => $dto->categoryId,
                ]);
            });

            if (!$updated) {
                throw new ProductUpdateException(
                    "The product could not be updated."
                );
            }
        } catch (\Throwable $ex) {
            try {
                if ($uploadedNewImage) {
                    $this->imageStorageService->deleteImage($newImagePath);
                } elseif ($movedExistingImage) {
                    $this->imageStorageService->restoreImage(
                        $newImagePath,
                        $oldImagePath
                    );
                }
            } catch (\Throwable $cleanupException) {
                report($cleanupException);
            }

            if ($ex instanceof ProductUpdateException) {
                throw $ex;
            }

            throw new ProductUpdateException(
                "The product update failed. The previous image was restored where possible.",
                0,
                $ex
            );
        }

        if ($uploadedNewImage) {
            try {
                $this->imageStorageService->deleteImage($oldImagePath);
            } catch (\Throwable $cleanupException) {
                report($cleanupException);
            }
        }

        return true;
    }

    public function deleteProduct(int $id): bool
    {
        $product = $this->getProductById($id);
        $imagePath = $product->image_path;

        $deleted = DB::transaction(function () use ($product) {
            return $product->delete();
        });

        if (!$deleted) {
            throw new ProductNotFoundException(
                "The product could not be deleted."
            );
        }

        try {
            $this->imageStorageService->deleteImage($imagePath);
        } catch (\Throwable $cleanupException) {
            report($cleanupException);
        }

        return true;
    }
}
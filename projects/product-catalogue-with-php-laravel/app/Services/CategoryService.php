<?php

namespace App\Services;

use App\Exceptions\CategoryAlreadyExistsException;
use App\Exceptions\CategoryDeletionException;
use App\Exceptions\CategoryNotCreatedException;
use App\Exceptions\CategoryNotFoundException;
use App\Exceptions\CategoryUpdateException;
use App\Exceptions\DefaultCategoryDeletionException;
use App\Exceptions\FolderNotCreatedException;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CategoryService
{
    private const DEFAULT_CATEGORY_ID = 1;

    public function __construct(
        private Category $categoryRepo,
        private Product $productRepo
    ) {}

    public function createCategory(string $name): bool
    {
        $normalizedName = $this->normalizeName($name);

        if ($this->categoryRepo->where('name', $normalizedName)->first() !== null) {
            throw new CategoryAlreadyExistsException(
                "A category with that name already exists."
            );
        }

        $folderName = mb_strtolower(
            preg_replace(
                '/^-|-$/',
                '',
                preg_replace('/[^\p{L}\p{N}]+/u', '-', $normalizedName)
            )
        );

        $categoryPath = 'products/' . $folderName;

        if (
            $folderName === '' ||
            !preg_match('/^[\p{L}\p{N}-]+$/u', $folderName)
        ) {
            throw new \InvalidArgumentException(
                "The category folder name is invalid."
            );
        }

        $folderExisted = Storage::disk('public')->exists($categoryPath);

        try {
            $directoryCreated = Storage::disk('public')->makeDirectory(
                $categoryPath
            );
        } catch (\Throwable $ex) {
            throw new FolderNotCreatedException(
                "The folder for this category could not be created.",
                $ex
            );
        }

        if (!$directoryCreated) {
            throw new FolderNotCreatedException(
                "The folder for this category could not be created."
            );
        }

        try {
            $this->categoryRepo->create([
                'name' => $normalizedName,
                'folder_name' => $folderName
            ]);

            return true;
        } catch (QueryException $ex) {
            $this->removeNewEmptyFolder($categoryPath, $folderExisted);

            $sqlState = $ex->errorInfo[0] ?? $ex->getCode();

            // 23505 = PostgreSQL unique violation, 23000 = SQLite/MySQL unique violation
            if (in_array($sqlState, ['23505', '23000'], true)) {
                throw new CategoryAlreadyExistsException(
                    "A category with that name or folder already exists."
                );
            }

            throw new CategoryNotCreatedException(
                "The category could not be saved."
            );
        } catch (\Throwable $ex) {
            $this->removeNewEmptyFolder($categoryPath, $folderExisted);

            throw new CategoryNotCreatedException(
                "The category could not be saved."
            );
        }
    }

    /**
     * Check a raw category name and return it in tidy "Title Case".
     * Shared by createCategory() and updateCategory() so both follow the same rules.
     */
    private function normalizeName(string $name): string
    {
        if (blank($name)) {
            throw new \InvalidArgumentException(
                "Please enter a category name."
            );
        }

        $trimmedName = trim($name);

        if (!preg_match("/^[\p{L}\p{N} &'()-]+$/u", $trimmedName)) {
            throw new \InvalidArgumentException(
                "Category names may contain letters, numbers, spaces, apostrophes, brackets and hyphens."
            );
        }

        $normalizedName = implode(' ', array_map(function ($word) {
            return mb_strtoupper(mb_substr($word, 0, 1))
                . mb_strtolower(mb_substr($word, 1));
        }, preg_split('/\s+/', $trimmedName, -1, PREG_SPLIT_NO_EMPTY)));

        return $normalizedName;
    }

    private function removeNewEmptyFolder(
        string $categoryPath,
        bool $folderExisted
    ): void {
        if (!$folderExisted) {
            try {
                $absolutePath = Storage::disk('public')->path($categoryPath);

                if (is_dir($absolutePath) && !@rmdir($absolutePath)) {
                    report(new \RuntimeException(
                        "The newly created category folder could not be removed."
                    ));
                }
            } catch (\Throwable $cleanupException) {
                report($cleanupException);
            }
        }
    }

    public function getCategoryById(int $id, string $message): Category
    {
        if ($id <= 0) {
            throw new \InvalidArgumentException("Invalid category ID.");
        }

        $category = $this->categoryRepo->find($id);

        if ($category === null) {
            throw new CategoryNotFoundException($message);
        }

        return $category;
    }

    public function listAllCategory(): EloquentCollection
    {
        return $this->categoryRepo->all();
    }

    /**
     * Rename a category. Only the display name changes: the folder name stays
     * the same on purpose, so every stored product image path remains valid.
     */
    public function updateCategory(int $id, string $name): Category
    {
        $category = $this->getCategoryById(
            $id,
            "The category you are trying to edit does not exist."
        );

        $normalizedName = $this->normalizeName($name);

        $nameTaken = $this->categoryRepo
            ->where('name', $normalizedName)
            ->where('id', '!=', $id)
            ->exists();

        if ($nameTaken) {
            throw new CategoryAlreadyExistsException(
                "A category with that name already exists."
            );
        }

        try {
            $category->update(['name' => $normalizedName]);
        } catch (\Throwable $ex) {
            throw new CategoryUpdateException(
                "The category could not be updated.",
                0,
                $ex
            );
        }

        return $category;
    }

    /** All categories with a `products_count` column, for the admin list. */
    public function listWithProductCounts(): EloquentCollection
    {
        return $this->categoryRepo->withCount('products')->orderBy('name')->get();
    }

    /** Categories that have at least one product, with a cover product, for the storefront. */
    public function listForStorefront(): EloquentCollection
    {
        return $this->categoryRepo
            ->has('products')
            ->withCount('products')
            ->with('coverProduct')
            ->orderBy('name')
            ->get();
    }

    public function deleteCategory(int $id): bool
    {
        if ($id <= 0) {
            throw new \InvalidArgumentException("Invalid category ID.");
        }

        if ($id === self::DEFAULT_CATEGORY_ID) {
            throw new DefaultCategoryDeletionException(
                "This Default category cannot be deleted."
            );
        }

        $category = $this->getCategoryById(
            $id,
            "The category you are trying to delete does not exist."
        );

        $defaultCategory = $this->getCategoryById(
            self::DEFAULT_CATEGORY_ID,
            "The required Default category (ID 1) is missing!"
        );

        // Validate folder names from the database
        foreach ([$category->folder_name, $defaultCategory->folder_name] as $folderName) {
            if (
                !is_string($folderName) ||
                !preg_match('/^[\p{L}\p{N}-]+$/u', $folderName)
            ) {
                throw new CategoryDeletionException(
                    "A category contains an invalid folder name."
                );
            }
        }

        // Ensure the products directory exists
        if (!Storage::disk('public')->makeDirectory('products')) {
            throw new CategoryDeletionException(
                "Products directory could not be created."
            );
        }

        $absolutePath = realpath(
            Storage::disk('public')->path('products')
        );

        if ($absolutePath === false) {
            throw new CategoryDeletionException(
                "Products directory not found."
            );
        }

        $oldRelativePath = 'products/' . $category->folder_name;
        $defaultRelativePath = 'products/' . $defaultCategory->folder_name;

        $oldFolder = Storage::disk('public')->path($oldRelativePath);
        $defaultFolder = Storage::disk('public')->path($defaultRelativePath);

        if (
            !str_starts_with($oldFolder, $absolutePath . DIRECTORY_SEPARATOR) ||
            $oldFolder === $absolutePath ||
            !str_starts_with($defaultFolder, $absolutePath . DIRECTORY_SEPARATOR) ||
            $defaultFolder === $absolutePath
        ) {
            throw new CategoryDeletionException(
                "A category contains an invalid folder path."
            );
        }

        // Reject a category folder that resolves outside products
        $resolvedOldFolder = realpath($oldFolder);

        if (
            $resolvedOldFolder !== false &&
            !str_starts_with(
                $resolvedOldFolder,
                $absolutePath . DIRECTORY_SEPARATOR
            )
        ) {
            throw new CategoryDeletionException(
                "A category contains an invalid folder path."
            );
        }

        $movedImages = [];

        try {
            DB::transaction(function () use (
                $id,
                $category,
                $defaultCategory,
                $absolutePath,
                $oldFolder,
                $defaultFolder,
                $oldRelativePath,
                $defaultRelativePath,
                &$movedImages
            ) {
                // Lock the category records while processing deletion
                $lockedCategory = $this->categoryRepo
                    ->newQuery()
                    ->whereKey($id)
                    ->lockForUpdate()
                    ->first();

                if ($lockedCategory === null) {
                    throw new CategoryNotFoundException(
                        "The category you are trying to delete does not exist."
                    );
                }

                $lockedDefaultCategory = $this->categoryRepo
                    ->newQuery()
                    ->whereKey(self::DEFAULT_CATEGORY_ID)
                    ->lockForUpdate()
                    ->first();

                if ($lockedDefaultCategory === null) {
                    throw new CategoryDeletionException(
                        "The required Default category (ID 1) is missing!"
                    );
                }

                if (
                    $lockedCategory->folder_name !== $category->folder_name ||
                    $lockedDefaultCategory->folder_name !== $defaultCategory->folder_name
                ) {
                    throw new CategoryDeletionException(
                        "Category folder information changed during deletion."
                    );
                }

                // Create the Default folder if it does not exist
                if (!Storage::disk('public')->makeDirectory($defaultRelativePath)) {
                    throw new CategoryDeletionException(
                        "The Default category folder could not be created."
                    );
                }

                $canonicalDefaultFolder = realpath($defaultFolder);

                if (
                    $canonicalDefaultFolder === false ||
                    !str_starts_with(
                        $canonicalDefaultFolder,
                        $absolutePath . DIRECTORY_SEPARATOR
                    )
                ) {
                    throw new CategoryDeletionException(
                        "The Default category folder has an invalid path."
                    );
                }

                // Retrieve and lock affected products
                $affectedProducts = $this->productRepo
                    ->newQuery()
                    ->where('category_id', $id)
                    ->lockForUpdate()
                    ->get();

                foreach ($affectedProducts as $product) {

                    $updatedImagePath = $product->image_path;

                    if (
                        $updatedImagePath !== null &&
                        trim($updatedImagePath) !== ''
                    ) {
                        $sourceRelativePath = str_replace(
                            '\\',
                            '/',
                            $updatedImagePath
                        );

                        $expectedSourcePrefix = $oldRelativePath . '/';

                        if (!str_starts_with(
                            $sourceRelativePath,
                            $expectedSourcePrefix
                        )) {
                            throw new CategoryDeletionException(
                                "A product has an invalid image path."
                            );
                        }

                        $source = realpath(
                            Storage::disk('public')->path($sourceRelativePath)
                        );

                        $canonicalOldFolder = realpath($oldFolder);

                        if (
                            $source === false ||
                            !is_file($source)
                        ) {
                            throw new CategoryDeletionException(
                                "An image belonging to this category is missing: "
                                    . $product->image_path
                            );
                        }

                        if (
                            $canonicalOldFolder === false ||
                            !str_starts_with(
                                $source,
                                $absolutePath . DIRECTORY_SEPARATOR
                            ) ||
                            !str_starts_with(
                                $source,
                                $canonicalOldFolder . DIRECTORY_SEPARATOR
                            )
                        ) {
                            throw new CategoryDeletionException(
                                "A product has an invalid image path."
                            );
                        }

                        $newFileName = 'product-' . $product->id
                            . '-' . basename($sourceRelativePath);

                        $destinationRelativePath = $defaultRelativePath
                            . '/' . $newFileName;

                        $destination = Storage::disk('public')->path(
                            $destinationRelativePath
                        );

                        if (!str_starts_with(
                            $destination,
                            $canonicalDefaultFolder . DIRECTORY_SEPARATOR
                        )) {
                            throw new CategoryDeletionException(
                                "The destination image path is invalid."
                            );
                        }

                        // Move the image
                        if (!Storage::disk('public')->move(
                            $sourceRelativePath,
                            $destinationRelativePath
                        )) {
                            throw new CategoryDeletionException(
                                "A product image could not be moved."
                            );
                        }

                        $movedImages[] = [
                            'source' => $sourceRelativePath,
                            'destination' => $destinationRelativePath
                        ];

                        $updatedImagePath = $destinationRelativePath;
                    }

                    // Reassign every product, including products without images
                    $updated = $product->update([
                        'name' => $product->name,
                        'description' => $product->description,
                        'price' => $product->price,
                        'image_path' => $updatedImagePath,
                        'category_id' => self::DEFAULT_CATEGORY_ID
                    ]);

                    if (!$updated) {
                        throw new CategoryDeletionException(
                            "A product could not be reassigned to the Default category."
                        );
                    }
                }

                // Delete the category after all products have been reassigned
                $deleted = $lockedCategory->delete();

                if (!$deleted) {
                    throw new CategoryDeletionException(
                        "The category could not be deleted from the database."
                    );
                }
            }, 1);
        } catch (\Throwable $ex) {

            // Restore moved files if the database transaction fails
            $this->restoreMovedImages($movedImages, $ex);

            if ($ex instanceof CategoryDeletionException) {
                throw $ex;
            }

            throw new CategoryDeletionException(
                "Category deletion failed. The database changes were rolled back.",
                0,
                $ex
            );
        }

        // The database transaction has committed.
        // Remove only the now-empty old category directory.
        try {
            if (is_dir($oldFolder) && !@rmdir($oldFolder)) {
                report(new \RuntimeException(
                    "The old category folder could not be removed."
                ));
            }
        } catch (\Throwable $cleanupException) {
            report($cleanupException);
        }

        return true;
    }

    private function restoreMovedImages(
        array $movedImages,
        \Throwable $originalException
    ): void {
        for (
            $index = count($movedImages) - 1;
            $index >= 0;
            $index--
        ) {
            $moved = $movedImages[$index];

            try {
                // Recreate the original source directory
                $sourceDirectory = dirname($moved['source']);

                if (!Storage::disk('public')->makeDirectory($sourceDirectory)) {
                    throw new \RuntimeException(
                        "The original image directory could not be recreated."
                    );
                }

                // Move the image back to its original location
                if (Storage::disk('public')->exists($moved['destination'])) {
                    if (!Storage::disk('public')->move(
                        $moved['destination'],
                        $moved['source']
                    )) {
                        throw new \RuntimeException(
                            "A moved image could not be restored."
                        );
                    }
                }
            } catch (\Throwable $rollbackException) {
                // PHP has no native addSuppressed() equivalent
                report($rollbackException);
            }
        }
    }
}

<?php

namespace App\Services;

use App\Exceptions\CategoryNotFoundException;
use App\Exceptions\ImageStorageException;
use App\Exceptions\InvalidImageException;
use App\Models\Category;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ImageStorageService
{
    public function __construct(
        private Category $categoryModel
    ) {}

    // Store an image
    public function storeImage(?UploadedFile $image, int $categoryId): string
    {
        if ($image === null || !$image->isValid()) {
            throw new InvalidImageException("Please upload a valid product image.");
        }

        $category = $this->getCategory($categoryId);
        $originalFilename = $image->getClientOriginalName();

        if (blank($originalFilename)) {
            throw new InvalidImageException("The uploaded image has no valid filename.");
        }

        $extension = $this->getExtension($originalFilename);

        if (preg_match('/^\.(jpg|jpeg|png|webp)$/i', $extension) !== 1) {
            throw new InvalidImageException(
                "Only JPG, JPEG, PNG and WEBP images are allowed."
            );
        }

        $filename = \Illuminate\Support\Str::uuid() . strtolower($extension);
        $categoryDirectory = $this->getCategoryDirectory($category->folder_name);
        $destination = $this->getRelativePath($category->folder_name, $filename);

        try {
            Storage::disk('public')->makeDirectory($categoryDirectory);

            if (!$image->storeAs($categoryDirectory, $filename, 'public')) {
                throw new \RuntimeException("Image storage failed.");
            }

            return $destination;
        } catch (\Throwable $ex) {
            throw new ImageStorageException(
                "The uploaded product image could not be saved.",
                0,
                $ex
            );
        }
    }

    // Move an image to another category
    public function moveImage(string $currentImagePath, int $newCategoryId): string
    {
        $category = $this->getCategory($newCategoryId);
        $source = $this->resolveImagePath($currentImagePath);

        if (!is_file(Storage::disk('public')->path($source))) {
            throw new ImageStorageException(
                "The existing product image could not be found."
            );
        }

        $destinationDirectory = $this->getCategoryDirectory($category->folder_name);
        $destination = $this->getRelativePath(
            $category->folder_name,
            basename($source)
        );

        if ($source === $destination) {
            return $source;
        }

        try {
            Storage::disk('public')->makeDirectory($destinationDirectory);

            if (Storage::disk('public')->exists($destination)) {
                throw new \RuntimeException("The destination image already exists.");
            }

            if (!Storage::disk('public')->move($source, $destination)) {
                throw new \RuntimeException("Image movement failed.");
            }

            return $destination;
        } catch (\Throwable $ex) {
            throw new ImageStorageException(
                "The product image could not be moved to the selected category.",
                0,
                $ex
            );
        }
    }

    // Restore an image after a failed update
    public function restoreImage(string $currentPath, string $originalPath): void
    {
        $source = $this->resolveImagePath($currentPath);
        $destination = $this->resolveImagePath($originalPath);

        try {
            if (!is_file(Storage::disk('public')->path($source))) {
                throw new \RuntimeException("The image being restored does not exist.");
            }

            Storage::disk('public')->makeDirectory(dirname($destination));

            if (Storage::disk('public')->exists($destination)) {
                Storage::disk('public')->delete($destination);
            }

            if (!Storage::disk('public')->move($source, $destination)) {
                throw new \RuntimeException("Image restoration failed.");
            }
        } catch (\Throwable $ex) {
            throw new ImageStorageException(
                "The product image could not be restored after the update failed.",
                0,
                $ex
            );
        }
    }

    // Delete an image
    public function deleteImage(string $imagePath): void
    {
        if (blank($imagePath)) {
            return;
        }

        $resolvedPath = $this->resolveImagePath($imagePath);

        try {
            Storage::disk('public')->delete($resolvedPath);
        } catch (\Throwable $ex) {
            throw new ImageStorageException(
                "The product image could not be deleted.",
                0,
                $ex
            );
        }
    }

    // Retrieve a category
    private function getCategory(int $categoryId): Category
    {
        if ($categoryId <= 0) {
            throw new CategoryNotFoundException("Please select a valid category.");
        }

        return $this->categoryModel->find($categoryId)
            ?? throw new CategoryNotFoundException(
                "The selected category does not exist."
            );
    }

    // Get and validate a category directory
    private function getCategoryDirectory(string $folderName): string
    {
        if (
            blank($folderName) ||
            str_contains($folderName, '/') ||
            str_contains($folderName, '\\') ||
            $folderName === '.' ||
            $folderName === '..'
        ) {
            throw new InvalidImageException(
                "The selected category folder is invalid."
            );
        }

        return 'products/' . $folderName;
    }

    // Resolve and validate an image path
    private function resolveImagePath(string $imagePath): string
    {
        if (blank($imagePath) || str_contains($imagePath, '\\')) {
            throw new InvalidImageException(
                "The product image path is invalid."
            );
        }

        $parts = explode('/', $imagePath);

        if (
            count($parts) !== 3 ||
            $parts[0] !== 'products' ||
            in_array('', $parts, true) ||
            in_array('.', $parts, true) ||
            in_array('..', $parts, true)
        ) {
            throw new InvalidImageException(
                "The product image path is outside the products folder."
            );
        }

        return $imagePath;
    }

    // Get a relative image path
    private function getRelativePath(string $folderName, string $filename): string
    {
        return 'products/' . $folderName . '/' . $filename;
    }

    // Get the extension of a file
    private function getExtension(string $filename): string
    {
        $dotIndex = strrpos($filename, '.');

        return $dotIndex === false ? '' : substr($filename, $dotIndex);
    }
}
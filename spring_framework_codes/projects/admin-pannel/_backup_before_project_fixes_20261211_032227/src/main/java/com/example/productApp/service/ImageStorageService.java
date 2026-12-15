
package com.example.productApp.service;

import com.example.productApp.model.CategoryModel;
import com.example.productApp.repository.CategoryRepository;
import org.springframework.stereotype.Service;
import org.springframework.web.multipart.MultipartFile;

import java.io.IOException;
import java.nio.file.Files;
import java.nio.file.Path;
import java.nio.file.Paths;
import java.util.UUID;

@Service
public class ImageStorageService {

    private final CategoryRepository categoryRepo;

    private static final Path ASSETS_PATH = Paths.get("assets")
            .toAbsolutePath()
            .normalize();

    public ImageStorageService(CategoryRepository categoryRepo) {
        this.categoryRepo = categoryRepo;
    }

    // Store an uploaded image
    public String storeImage(MultipartFile image, Long categoryId) {

        if (image == null || image.isEmpty()) {
            throw new IllegalArgumentException(
                    "Please upload a product image."
            );
        }

        CategoryModel category = getCategory(categoryId);

        String originalFilename = image.getOriginalFilename();

        if (originalFilename == null || originalFilename.isBlank()) {
            throw new IllegalArgumentException("Invalid image filename.");
        }

        String extension = getFileExtension(originalFilename);

        if (!extension.matches("(?i)\\.(jpg|jpeg|png|webp)")) {
            throw new IllegalArgumentException(
                    "Only JPG, JPEG, PNG and WEBP images are allowed."
            );
        }

        String newFilename = UUID.randomUUID() + extension.toLowerCase();

        Path categoryDirectory = getCategoryDirectory(category.folderName());

        try {
            Files.createDirectories(categoryDirectory);

            Path destination = categoryDirectory.resolve(newFilename);

            image.transferTo(destination);

            return getRelativePath(category.folderName(), newFilename);

        } catch (IOException | IllegalStateException e) {
            throw new IllegalStateException(
                    "Failed to store product image.",
                    e
            );
        }
    }

    // Move an existing image into another category
    public String moveImage(String currentImagePath, Long newCategoryId) {

        CategoryModel category = getCategory(newCategoryId);

        Path source = resolveImagePath(currentImagePath);

        if (!Files.exists(source)) {
            throw new IllegalStateException("Existing product image was not found.");
        }

        Path destinationDirectory =
                getCategoryDirectory(category.folderName());

        String filename = source.getFileName().toString();

        Path destination = destinationDirectory.resolve(filename);

        try {
            Files.createDirectories(destinationDirectory);

            Files.move(source, destination);

            return getRelativePath(category.folderName(), filename);

        } catch (IOException e) {
            throw new IllegalStateException(
                    "Failed to move product image.",
                    e
            );
        }
    }

    // Restore an image to its previous location
    public void restoreImage(String currentPath, String originalPath) {

        Path source = resolveImagePath(currentPath);
        Path destination = resolveImagePath(originalPath);

        try {
            Files.createDirectories(destination.getParent());

            if (Files.exists(source)) {
                Files.move(source, destination);
            }

        } catch (IOException e) {
            throw new IllegalStateException(
                    "Failed to restore product image.",
                    e
            );
        }
    }

    // Delete an image
    public void deleteImage(String imagePath) {

        if (imagePath == null || imagePath.isBlank()) {
            return;
        }

        try {
            Files.deleteIfExists(resolveImagePath(imagePath));

        } catch (IOException e) {
            throw new IllegalStateException(
                    "Failed to delete product image.",
                    e
            );
        }
    }

    private CategoryModel getCategory(Long categoryId) {

        return categoryRepo.findById(categoryId)
                .orElseThrow(() ->
                        new IllegalArgumentException(
                                "Selected category does not exist."
                        )
                );
    }

    private Path getCategoryDirectory(String folderName) {

        Path directory = ASSETS_PATH.resolve(folderName).normalize();

        if (!directory.startsWith(ASSETS_PATH)
                || directory.equals(ASSETS_PATH)) {
            throw new IllegalArgumentException(
                    "Invalid category directory."
            );
        }

        return directory;
    }

    private Path resolveImagePath(String imagePath) {

        Path path = Paths.get(imagePath);

        if (path.isAbsolute()) {
            throw new IllegalArgumentException("Invalid image path.");
        }

        Path resolved = Paths.get("").toAbsolutePath()
                .resolve(path)
                .normalize();

        if (!resolved.startsWith(ASSETS_PATH)
                || resolved.equals(ASSETS_PATH)) {
            throw new IllegalArgumentException("Invalid image path.");
        }

        return resolved;
    }

    private String getRelativePath(String folderName, String filename) {

        return Paths.get("assets")
                .resolve(folderName)
                .resolve(filename)
                .toString()
                .replace("\\", "/");
    }

    private String getFileExtension(String filename) {

        int dotIndex = filename.lastIndexOf('.');

        if (dotIndex == -1) {
            return "";
        }

        return filename.substring(dotIndex);
    }
}

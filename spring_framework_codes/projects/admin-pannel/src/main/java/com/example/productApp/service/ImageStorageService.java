package com.example.productApp.service;

import com.example.productApp.exception.CategoryNotFoundException;
import com.example.productApp.exception.ImageStorageException;
import com.example.productApp.exception.InvalidImageException;
import com.example.productApp.model.CategoryModel;
import com.example.productApp.repository.CategoryRepository;
import org.springframework.stereotype.Service;
import org.springframework.web.multipart.MultipartFile;

import java.io.IOException;
import java.nio.file.Files;
import java.nio.file.InvalidPathException;
import java.nio.file.Path;
import java.nio.file.Paths;
import java.nio.file.StandardCopyOption;
import java.util.UUID;

@Service
public class ImageStorageService {

    private static final Path ASSETS_PATH = Paths.get("assets")
            .toAbsolutePath()
            .normalize();

    private final CategoryRepository categoryRepo;

    public ImageStorageService(CategoryRepository categoryRepo) {
        this.categoryRepo = categoryRepo;
    }

    public String storeImage(MultipartFile image, Long categoryId) {
        if (image == null || image.isEmpty()) {
            throw new InvalidImageException("Please upload a product image.");
        }

        CategoryModel category = getCategory(categoryId);
        String originalFilename = image.getOriginalFilename();

        if (originalFilename == null || originalFilename.isBlank()) {
            throw new InvalidImageException("The uploaded image has no valid filename.");
        }

        String extension = getFileExtension(originalFilename);
        if (!extension.matches("(?i)\\.(jpg|jpeg|png|webp)")) {
            throw new InvalidImageException(
                    "Only JPG, JPEG, PNG and WEBP images are allowed."
            );
        }

        String filename = UUID.randomUUID() + extension.toLowerCase();
        Path categoryDirectory = getCategoryDirectory(category.folderName());
        Path destination = categoryDirectory.resolve(filename).normalize();

        try {
            Files.createDirectories(categoryDirectory);
            image.transferTo(destination);
            return getRelativePath(category.folderName(), filename);
        } catch (IOException | IllegalStateException exception) {
            throw new ImageStorageException(
                    "The uploaded product image could not be saved.",
                    exception
            );
        }
    }

    public String moveImage(String currentImagePath, Long newCategoryId) {
        CategoryModel category = getCategory(newCategoryId);
        Path source = resolveImagePath(currentImagePath);

        if (!Files.isRegularFile(source)) {
            throw new ImageStorageException(
                    "The existing product image could not be found."
            );
        }

        Path destinationDirectory = getCategoryDirectory(category.folderName());
        Path destination = destinationDirectory
                .resolve(source.getFileName())
                .normalize();

        try {
            Files.createDirectories(destinationDirectory);
            Files.move(source, destination);
            return getRelativePath(category.folderName(), destination.getFileName().toString());
        } catch (IOException exception) {
            throw new ImageStorageException(
                    "The product image could not be moved to the selected category.",
                    exception
            );
        }
    }

    public void restoreImage(String currentPath, String originalPath) {
        Path source = resolveImagePath(currentPath);
        Path destination = resolveImagePath(originalPath);

        try {
            if (!Files.exists(source)) {
                throw new IOException("The image being restored does not exist.");
            }

            Files.createDirectories(destination.getParent());
            Files.move(source, destination, StandardCopyOption.REPLACE_EXISTING);
        } catch (IOException exception) {
            throw new ImageStorageException(
                    "The product image could not be restored after the update failed.",
                    exception
            );
        }
    }

    public void deleteImage(String imagePath) {
        if (imagePath == null || imagePath.isBlank()) {
            return;
        }

        try {
            Files.deleteIfExists(resolveImagePath(imagePath));
        } catch (IOException exception) {
            throw new ImageStorageException(
                    "The product image could not be deleted.",
                    exception
            );
        }
    }

    private CategoryModel getCategory(Long categoryId) {
        if (categoryId == null || categoryId <= 0) {
            throw new CategoryNotFoundException("Please select a valid category.");
        }

        return categoryRepo.findById(categoryId)
                .orElseThrow(() -> new CategoryNotFoundException(
                        "The selected category does not exist."
                ));
    }

    private Path getCategoryDirectory(String folderName) {
        if (folderName == null || folderName.isBlank()) {
            throw new InvalidImageException("The selected category has an invalid folder.");
        }

        Path directory = ASSETS_PATH.resolve(folderName).normalize();
        if (!directory.startsWith(ASSETS_PATH) || directory.equals(ASSETS_PATH)) {
            throw new InvalidImageException("The selected category folder is invalid.");
        }

        return directory;
    }

    private Path resolveImagePath(String imagePath) {
        if (imagePath == null || imagePath.isBlank()) {
            throw new InvalidImageException("The product image path is empty.");
        }

        try {
            Path relativePath = Paths.get(imagePath);
            if (relativePath.isAbsolute()) {
                throw new InvalidImageException("The product image path is invalid.");
            }

            Path resolved = Paths.get("").toAbsolutePath()
                    .resolve(relativePath)
                    .normalize();

            if (!resolved.startsWith(ASSETS_PATH) || resolved.equals(ASSETS_PATH)) {
                throw new InvalidImageException("The product image path is outside the assets folder.");
            }

            return resolved;
        } catch (InvalidPathException exception) {
            throw new InvalidImageException("The product image path is invalid.");
        }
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
        return dotIndex < 0 ? "" : filename.substring(dotIndex);
    }
}
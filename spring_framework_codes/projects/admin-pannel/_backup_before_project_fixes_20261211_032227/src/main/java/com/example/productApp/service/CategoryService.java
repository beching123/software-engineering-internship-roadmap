package com.example.productApp.service;

import com.example.productApp.exception.CategoryAlreadyExistsException;
import com.example.productApp.exception.CategoryNotCreatedException;
import com.example.productApp.exception.FolderNotCreatedException;
import com.example.productApp.model.CategoryModel;
import com.example.productApp.model.ProductModel;
import com.example.productApp.repository.CategoryRepository;
import com.example.productApp.repository.ProductRepository;

import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;

import java.io.IOException;
import java.nio.file.Files;
import java.nio.file.Path;
import java.nio.file.Paths;
import java.nio.file.StandardCopyOption;

import java.util.ArrayList;
import java.util.Arrays;
import java.util.List;
import java.util.Locale;
import java.util.Optional;
import java.util.stream.Collectors;

@Service
public class CategoryService {

    private static final Long DEFAULT_CATEGORY_ID = 1L;

    private final CategoryRepository categoryRepo;
    private final ProductRepository productRepo;

    // Constructor injection
    public CategoryService(
            CategoryRepository categoryRepo,
            ProductRepository productRepo) {

        this.categoryRepo = categoryRepo;
        this.productRepo = productRepo;
    }


    // 1. CREATE CATEGORY
    public boolean createCategory(String name) {

        // Validate input
        if (name == null) {
            throw new IllegalArgumentException(
                    "Invalid category name!");
        }

        name = name.trim();

        if (name.isBlank()) {
            throw new IllegalArgumentException(
                    "Invalid category name!");
        }

        // Normalize category name
        String normalizedName = Arrays.stream(name.split("\\s+"))
                .map(word ->
                        word.substring(0, 1).toUpperCase(Locale.ROOT)
                                + word.substring(1).toLowerCase(Locale.ROOT))
                .collect(Collectors.joining(" "));

        // Check for duplicate category
        if (categoryRepo.findByName(normalizedName).isPresent()) {
            throw new CategoryAlreadyExistsException(
                    "Category already exists!");
        }

        // Generate folder name
        String folderName = Arrays.stream(
                        normalizedName.split("\\s+"))
                .map(word -> word.toLowerCase(Locale.ROOT))
                .collect(Collectors.joining("-"));

        // Construct folder path
        Path assetsPath = Paths.get("assets");
        Path categoryPath = assetsPath.resolve(folderName);

        // Check whether folder already exists
        boolean folderExisted = Files.exists(categoryPath);

        // Create category folder
        try {
            Files.createDirectories(categoryPath);

        } catch (IOException ex) {
            throw new FolderNotCreatedException(
                    "Category folder could not be created!", ex);
        }

        // Save category in database
        try {
            categoryRepo.create(normalizedName, folderName);

            return true;

        } catch (RuntimeException ex) {

            // Remove newly created empty folder if DB insertion fails
            if (!folderExisted) {
                try {
                    Files.deleteIfExists(categoryPath);

                } catch (IOException cleanupEx) {
                    ex.addSuppressed(cleanupEx);
                }
            }

            throw new CategoryNotCreatedException(
                    "Category could not be saved!", ex);
        }
    }


    // 2. GET CATEGORY BY ID
    public CategoryModel getCategoryById(Long id) {

        if (id == null || id <= 0) {
            throw new IllegalArgumentException(
                    "Invalid category ID!");
        }

        return categoryRepo.findById(id)
                .orElseThrow(() ->
                        new IllegalArgumentException(
                                "Category not found!"));
    }


    // 3. GET ALL CATEGORIES
    public List<CategoryModel> getAllCategories() {

        return categoryRepo.findAll();
    }


    // 4. DELETE CATEGORY
    @Transactional
    public boolean deleteCategory(Long id) {

        // Validate category ID
        if (id == null || id <= 0) {
            throw new IllegalArgumentException(
                    "Invalid category ID!");
        }

        // Protect Default category
        if (id.equals(DEFAULT_CATEGORY_ID)) {
            throw new IllegalArgumentException(
                    "Default category cannot be deleted!");
        }

        // Find category to delete
        CategoryModel category = categoryRepo.findById(id)
                .orElseThrow(() ->
                        new IllegalArgumentException(
                                "Category not found!"));

        // Find Default category
        CategoryModel defaultCategory = categoryRepo
                .findById(DEFAULT_CATEGORY_ID)
                .orElseThrow(() ->
                        new IllegalStateException(
                                "Default category does not exist!"));

        // Prepare folder paths
        Path assetsPath = Paths.get("assets")
                .toAbsolutePath()
                .normalize();

        Path oldFolder = assetsPath.resolve(
                category.folderName()).normalize();

        Path defaultFolder = assetsPath.resolve(
                defaultCategory.folderName()).normalize();

        // Ensure both folders remain inside assets
        if (!oldFolder.startsWith(assetsPath)
                || !defaultFolder.startsWith(assetsPath)) {
            throw new IllegalStateException(
                    "Invalid category folder path!");
        }

        // Retrieve products belonging to this category
        List<ProductModel> affectedProducts = productRepo.findAll()
                .stream()
                .filter(product ->
                        product.categoryId() != null
                                && product.categoryId().equals(id))
                .toList();

        // Remember moved images for possible rollback
        List<MovedImage> movedImages = new ArrayList<>();

        try {

            // Create Default folder if necessary
            Files.createDirectories(defaultFolder);

            // Move images and update affected products
            for (ProductModel product : affectedProducts) {

                String newImagePath = product.imagePath();

                if (newImagePath != null
                        && !newImagePath.isBlank()) {

                    Path source = Paths.get(newImagePath)
                            .toAbsolutePath()
                            .normalize();

                    // Prevent paths outside assets
                    if (!source.startsWith(assetsPath)) {
                        throw new IllegalStateException(
                                "Invalid product image path!");
                    }

                    // Ensure the original image exists
                    if (!Files.exists(source)) {
                        throw new IllegalStateException(
                                "Product image not found: "
                                        + product.imagePath());
                    }

                    // Build a unique destination filename
                    String newFileName =
                            "product-" + product.id() + "-"
                                    + source.getFileName();

                    Path destination =
                            defaultFolder.resolve(newFileName);

                    // Move image to Default folder
                    Files.move(
                            source,
                            destination,
                            StandardCopyOption.REPLACE_EXISTING
                    );

                    movedImages.add(
                            new MovedImage(source, destination));

                    // Update image path for database
                    newImagePath = Paths.get("assets")
                            .resolve(defaultCategory.folderName())
                            .resolve(newFileName)
                            .toString()
                            .replace("\\", "/");
                }

                // Reassign product to Default category
                long updated = productRepo.updateById(
                        product.id(),
                        product.name(),
                        product.description(),
                        product.price(),
                        newImagePath,
                        DEFAULT_CATEGORY_ID
                );

                if (updated != 1) {
                    throw new IllegalStateException(
                            "Could not update product: "
                                    + product.id());
                }
            }

            // Delete category from database
            int deleted = categoryRepo.deleteById(id);

            if (deleted != 1) {
                throw new IllegalStateException(
                        "Category could not be deleted!");
            }

            // Delete old category folder.
            // This succeeds only if the folder is empty.
            Files.deleteIfExists(oldFolder);

            return true;

        } catch (IOException | RuntimeException ex) {

            // Restore moved images if the operation fails
            for (int i = movedImages.size() - 1;
                 i >= 0; i--) {

                MovedImage moved = movedImages.get(i);

                try {
                    Files.createDirectories(
                            moved.source().getParent());

                    Files.move(
                            moved.destination(),
                            moved.source(),
                            StandardCopyOption.REPLACE_EXISTING
                    );

                } catch (IOException rollbackEx) {
                    ex.addSuppressed(rollbackEx);
                }
            }

            throw new IllegalStateException(
                    "Category deletion failed!", ex);
        }
    }


    // HELPER RECORD FOR IMAGE ROLLBACK
    private record MovedImage(
            Path source,
            Path destination) {
    }
}
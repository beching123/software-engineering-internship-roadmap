package com.example.productApp.service;

import com.example.productApp.exception.CategoryAlreadyExistsException;
import com.example.productApp.exception.CategoryDeletionException;
import com.example.productApp.exception.CategoryNotCreatedException;
import com.example.productApp.exception.CategoryNotFoundException;
import com.example.productApp.exception.DefaultCategoryDeletionException;
import com.example.productApp.exception.FolderNotCreatedException;
import com.example.productApp.model.CategoryModel;
import com.example.productApp.model.ProductModel;
import com.example.productApp.repository.CategoryRepository;
import com.example.productApp.repository.ProductRepository;
import org.springframework.dao.DataIntegrityViolationException;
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
import java.util.stream.Collectors;

@Service
public class CategoryService {

    private static final Long DEFAULT_CATEGORY_ID = 1L;

    private final CategoryRepository categoryRepo;
    private final ProductRepository productRepo;

    public CategoryService(
            CategoryRepository categoryRepo,
            ProductRepository productRepo
    ) {
        this.categoryRepo = categoryRepo;
        this.productRepo = productRepo;
    }

    public boolean createCategory(String name) {
        if (name == null || name.isBlank()) {
            throw new IllegalArgumentException("Please enter a category name.");
        }

        String trimmedName = name.trim();

        // Do not allow path separators or other characters that could
        // turn a category name into a path outside the assets directory.
        if (!trimmedName.matches("[\\p{L}\\p{N}][\\p{L}\\p{N} &'()-]*")) {
            throw new IllegalArgumentException(
                    "Category names may contain letters, numbers, spaces, apostrophes, brackets and hyphens."
            );
        }

        String normalizedName = Arrays.stream(trimmedName.split("\\s+"))
                .map(word -> word.substring(0, 1).toUpperCase(Locale.ROOT)
                        + word.substring(1).toLowerCase(Locale.ROOT))
                .collect(Collectors.joining(" "));

        if (categoryRepo.findByName(normalizedName).isPresent()) {
            throw new CategoryAlreadyExistsException(
                    "A category with that name already exists."
            );
        }

        String folderName = normalizedName.toLowerCase(Locale.ROOT)
                .replaceAll("[^\\p{L}\\p{N}]+", "-")
                .replaceAll("^-|-$", "");

        Path assetsPath = Paths.get("assets").toAbsolutePath().normalize();
        Path categoryPath = assetsPath.resolve(folderName).normalize();

        if (!categoryPath.startsWith(assetsPath) || categoryPath.equals(assetsPath)) {
            throw new IllegalArgumentException("The category folder name is invalid.");
        }

        boolean folderExisted = Files.exists(categoryPath);

        try {
            Files.createDirectories(categoryPath);
        } catch (IOException exception) {
            throw new FolderNotCreatedException(
                    "The folder for this category could not be created.",
                    exception
            );
        }

        try {
            categoryRepo.create(normalizedName, folderName);
            return true;
        } catch (DataIntegrityViolationException exception) {
            removeNewEmptyFolder(categoryPath, folderExisted, exception);
            throw new CategoryAlreadyExistsException(
                    "A category with that name or folder already exists.",
                    exception
            );
        } catch (RuntimeException exception) {
            removeNewEmptyFolder(categoryPath, folderExisted, exception);
            throw new CategoryNotCreatedException(
                            "The category could not be saved.",
                            exception
            );
        }
    }

    private void removeNewEmptyFolder(
            Path categoryPath,
            boolean folderExisted,
            RuntimeException originalException
    ) {
        if (!folderExisted) {
            try {
                Files.deleteIfExists(categoryPath);
            } catch (IOException cleanupException) {
                originalException.addSuppressed(cleanupException);
            }
        }
    }

    public CategoryModel getCategoryById(Long id) {
        if (id == null || id <= 0) {
            throw new IllegalArgumentException("Invalid category ID.");
        }

        return categoryRepo.findById(id)
                .orElseThrow(() -> new CategoryNotFoundException(
                        "The requested category could not be found."
                ));
    }

    public List<CategoryModel> getAllCategories() {
        return categoryRepo.findAll();
    }

    @Transactional
    public boolean deleteCategory(Long id) {
        if (id == null || id <= 0) {
            throw new IllegalArgumentException("Invalid category ID.");
        }

        if (DEFAULT_CATEGORY_ID.equals(id)) {
            throw new DefaultCategoryDeletionException(
                    "The Default category cannot be deleted."
            );
        }

        CategoryModel category = categoryRepo.findById(id)
                .orElseThrow(() -> new CategoryNotFoundException(
                        "The category you are trying to delete does not exist."
                ));

        CategoryModel defaultCategory = categoryRepo.findById(DEFAULT_CATEGORY_ID)
                .orElseThrow(() -> new IllegalStateException(
                        "The required Default category (ID 1) is missing."
                ));

        Path assetsPath = Paths.get("assets").toAbsolutePath().normalize();
        Path oldFolder = assetsPath.resolve(category.folderName()).normalize();
        Path defaultFolder = assetsPath.resolve(defaultCategory.folderName()).normalize();

        if (!oldFolder.startsWith(assetsPath)
                || oldFolder.equals(assetsPath)
                || !defaultFolder.startsWith(assetsPath)
                || defaultFolder.equals(assetsPath)) {
            throw new CategoryDeletionException(
                    "A category contains an invalid folder path."
            );
        }

        List<ProductModel> affectedProducts = productRepo.findAll().stream()
                .filter(product -> id.equals(product.categoryId()))
                .toList();

        List<MovedImage> movedImages = new ArrayList<>();

        try {
            Files.createDirectories(defaultFolder);

            for (ProductModel product : affectedProducts) {
                String updatedImagePath = product.imagePath();

                if (updatedImagePath != null && !updatedImagePath.isBlank()) {
                    Path source = Paths.get(updatedImagePath)
                            .toAbsolutePath().normalize();

                    if (!source.startsWith(assetsPath)
                            || source.equals(assetsPath)) {
                        throw new CategoryDeletionException(
                                "A product has an invalid image path."
                        );
                    }

                    if (!Files.isRegularFile(source)) {
                        throw new CategoryDeletionException(
                                "An image belonging to this category is missing: "
                                        + product.imagePath()
                        );
                    }

                    String newFileName = "product-" + product.id()
                            + "-" + source.getFileName();

                    Path destination = defaultFolder.resolve(newFileName).normalize();

                    if (!destination.startsWith(defaultFolder)) {
                        throw new CategoryDeletionException(
                                "The destination image path is invalid."
                        );
                    }

                    Files.move(source, destination, StandardCopyOption.REPLACE_EXISTING);
                    movedImages.add(new MovedImage(source, destination));

                    updatedImagePath = Paths.get("assets")
                            .resolve(defaultCategory.folderName())
                            .resolve(newFileName)
                            .toString()
                            .replace("\\", "/");
                }

                int updated = productRepo.updateById(
                        product.id(),
                        product.name(),
                        product.description(),
                        product.price(),
                        updatedImagePath,
                        DEFAULT_CATEGORY_ID
                );

                if (updated != 1) {
                    throw new CategoryDeletionException(
                            "A product could not be reassigned to the Default category."
                    );
                }
            }

            int deleted = categoryRepo.deleteById(id);
            if (deleted != 1) {
                throw new CategoryDeletionException(
                        "The category could not be deleted from the database."
                );
            }

            Files.deleteIfExists(oldFolder);
            return true;

        } catch (IOException | RuntimeException exception) {
            restoreMovedImages(movedImages, exception);

            if (exception instanceof CategoryDeletionException deletionException) {
                throw deletionException;
            }

            throw new CategoryDeletionException(
                    "Category deletion failed. The database changes will be rolled back.",
                    exception
            );
        }
    }

    private void restoreMovedImages(
            List<MovedImage> movedImages,
            Exception originalException
    ) {
        for (int index = movedImages.size() - 1; index >= 0; index--) {
            MovedImage moved = movedImages.get(index);

            try {
                Files.createDirectories(moved.source().getParent());
                if (Files.exists(moved.destination())) {
                    Files.move(
                            moved.destination(),
                            moved.source(),
                            StandardCopyOption.REPLACE_EXISTING
                    );
                }
            } catch (IOException rollbackException) {
                originalException.addSuppressed(rollbackException);
            }
        }
    }

    private record MovedImage(Path source, Path destination) {
    }
}
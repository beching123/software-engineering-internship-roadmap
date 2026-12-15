# Apply reviewed fixes to the Product Management Spring Boot project.
# Run this script from the project root (the folder containing pom.xml).
# Existing target files are backed up before being replaced.

$ErrorActionPreference = "Stop"

if (-not (Test-Path ".\pom.xml")) {
    Write-Host "ERROR: pom.xml was not found. Run this script from your project root." -ForegroundColor Red
    exit 1
}

$JavaRoot = "src/main/java"
$PackageDir = Join-Path $JavaRoot "com/example/productApp"

# Recovery for projects whose Java sources are currently in src/com because
# an earlier packaging script flattened src/main/java.
if (-not (Test-Path $PackageDir) -and (Test-Path "src/com/example/productApp")) {
    New-Item -ItemType Directory -Path $JavaRoot -Force | Out-Null
    Move-Item "src/com" "$JavaRoot/com"
    Write-Host "Moved Java sources into Maven's standard src/main/java location." -ForegroundColor Yellow
}

if (-not (Test-Path $PackageDir)) {
    Write-Host "ERROR: Could not find com/example/productApp under src/main/java or src/com." -ForegroundColor Red
    exit 1
}

$BackupRoot = "_backup_before_project_fixes_" + (Get-Date -Format "yyyyMMdd_HHmmss")
New-Item -ItemType Directory -Path $BackupRoot -Force | Out-Null

function Backup-IfPresent([string]$RelativePath) {
    if (Test-Path $RelativePath) {
        $Destination = Join-Path $BackupRoot $RelativePath
        $Parent = Split-Path $Destination -Parent
        New-Item -ItemType Directory -Path $Parent -Force | Out-Null
        Copy-Item $RelativePath $Destination -Force
    }
}

function Write-ProjectFile([string]$RelativePath, [string]$Content) {
    Backup-IfPresent $RelativePath
    $Parent = Split-Path $RelativePath -Parent
    New-Item -ItemType Directory -Path $Parent -Force | Out-Null
    [System.IO.File]::WriteAllText(
        (Join-Path (Get-Location) $RelativePath),
        $Content,
        [System.Text.UTF8Encoding]::new($false)
    )
    Write-Host "Updated: $RelativePath" -ForegroundColor Green
}

$Files = @{

"src/main/java/com/example/productApp/model/CategoryModel.java" = @'
package com.example.productApp.model;

public record CategoryModel(
        Long id,
        String name,
        String folderName
) {
}
'@

"src/main/java/com/example/productApp/mapper/CategoryRowMapper.java" = @'
package com.example.productApp.mapper;

import com.example.productApp.model.CategoryModel;
import org.springframework.jdbc.core.RowMapper;

import java.sql.ResultSet;
import java.sql.SQLException;

public class CategoryRowMapper implements RowMapper<CategoryModel> {

    @Override
    public CategoryModel mapRow(ResultSet rs, int rowNum) throws SQLException {
        return new CategoryModel(
                rs.getLong("id"),
                rs.getString("name"),
                rs.getString("folder_name")
        );
    }
}
'@

"src/main/java/com/example/productApp/repository/CategoryRepository.java" = @'
package com.example.productApp.repository;

import com.example.productApp.mapper.CategoryRowMapper;
import com.example.productApp.model.CategoryModel;
import org.springframework.jdbc.core.JdbcTemplate;
import org.springframework.jdbc.support.GeneratedKeyHolder;
import org.springframework.jdbc.support.KeyHolder;
import org.springframework.stereotype.Repository;

import java.sql.PreparedStatement;
import java.sql.Statement;
import java.util.List;
import java.util.Optional;

@Repository
public class CategoryRepository {

    private final JdbcTemplate jdbc;
    private final CategoryRowMapper categoryRowMapper = new CategoryRowMapper();

    public CategoryRepository(JdbcTemplate jdbc) {
        this.jdbc = jdbc;
    }

    public Long create(String name, String folderName) {
        String sql = """
                INSERT INTO category_table (name, folder_name)
                VALUES (?, ?)
                """;

        KeyHolder keys = new GeneratedKeyHolder();

        jdbc.update(connection -> {
            PreparedStatement statement = connection.prepareStatement(
                    sql, Statement.RETURN_GENERATED_KEYS
            );
            statement.setString(1, name);
            statement.setString(2, folderName);
            return statement;
        }, keys);

        Number key = keys.getKey();
        if (key == null) {
            throw new IllegalStateException("The database did not return a category ID.");
        }

        return key.longValue();
    }

    public Optional<CategoryModel> findById(Long id) {
        String sql = """
                SELECT id, name, folder_name
                FROM category_table
                WHERE id = ?
                """;

        List<CategoryModel> rows = jdbc.query(sql, categoryRowMapper, id);
        return rows.stream().findFirst();
    }

    public List<CategoryModel> findAll() {
        String sql = """
                SELECT id, name, folder_name
                FROM category_table
                ORDER BY name
                """;

        return jdbc.query(sql, categoryRowMapper);
    }

    public Optional<CategoryModel> findByName(String name) {
        String sql = """
                SELECT id, name, folder_name
                FROM category_table
                WHERE LOWER(name) = LOWER(?)
                """;

        List<CategoryModel> rows = jdbc.query(sql, categoryRowMapper, name);
        return rows.stream().findFirst();
    }

    public int deleteById(Long id) {
        return jdbc.update(
                "DELETE FROM category_table WHERE id = ?",
                id
        );
    }
}
'@

"src/main/java/com/example/productApp/service/CategoryService.java" = @'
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
'@

"src/main/java/com/example/productApp/service/ImageStorageService.java" = @'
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
'@

"src/main/java/com/example/productApp/service/ProductService.java" = @'
package com.example.productApp.service;

import com.example.productApp.dto.ProductRequestDTO;
import com.example.productApp.exception.ImageStorageException;
import com.example.productApp.exception.ProductNotCreatedException;
import com.example.productApp.exception.ProductNotFoundException;
import com.example.productApp.exception.ProductUpdateException;
import com.example.productApp.model.ProductModel;
import com.example.productApp.repository.ProductRepository;
import org.springframework.stereotype.Service;
import org.springframework.web.multipart.MultipartFile;

import java.util.List;
import java.util.Objects;

@Service
public class ProductService {

    private final ProductRepository repo;
    private final ImageStorageService imageStorageService;

    public ProductService(
            ProductRepository repo,
            ImageStorageService imageStorageService
    ) {
        this.repo = repo;
        this.imageStorageService = imageStorageService;
    }

    public long createProduct(ProductRequestDTO dto) {
        String imagePath = imageStorageService.storeImage(
                dto.image(), dto.categoryId()
        );

        try {
            return repo.create(
                    dto.name(),
                    dto.description(),
                    dto.price(),
                    imagePath,
                    dto.categoryId()
            );
        } catch (RuntimeException exception) {
            try {
                imageStorageService.deleteImage(imagePath);
            } catch (RuntimeException cleanupException) {
                exception.addSuppressed(cleanupException);
            }

            throw new ProductNotCreatedException(
                    "The product could not be saved.",
                    exception
            );
        }
    }

    public ProductModel getProductById(long id) {
        if (id <= 0) {
            throw new IllegalArgumentException("Invalid product ID.");
        }

        return repo.findById(id)
                .orElseThrow(() -> new ProductNotFoundException(
                        "The requested product could not be found."
                ));
    }

    public List<ProductModel> getAllProduct() {
        return repo.findAll();
    }

    public List<ProductModel> searchProduct(String text) {
        if (text == null || text.isBlank()) {
            return repo.findAll();
        }
        return repo.findByName(text.trim());
    }

    public boolean updateProduct(Long id, ProductRequestDTO dto) {
        if (id == null || id <= 0) {
            throw new IllegalArgumentException("Invalid product ID.");
        }

        ProductModel existingProduct = getProductById(id);
        String oldImagePath = existingProduct.imagePath();
        String newImagePath = oldImagePath;

        MultipartFile newImage = dto.image();
        boolean uploadedNewImage = newImage != null && !newImage.isEmpty();
        boolean movedExistingImage = false;

        if (uploadedNewImage) {
            newImagePath = imageStorageService.storeImage(newImage, dto.categoryId());
        } else if (!Objects.equals(existingProduct.categoryId(), dto.categoryId())) {
            newImagePath = imageStorageService.moveImage(oldImagePath, dto.categoryId());
            movedExistingImage = true;
        }

        try {
            int rowsUpdated = repo.updateById(
                    id,
                    dto.name(),
                    dto.description(),
                    dto.price(),
                    newImagePath,
                    dto.categoryId()
            );

            if (rowsUpdated != 1) {
                throw new ProductUpdateException("The product could not be updated.");
            }
        } catch (RuntimeException exception) {
            try {
                if (uploadedNewImage) {
                    imageStorageService.deleteImage(newImagePath);
                } else if (movedExistingImage) {
                    imageStorageService.restoreImage(newImagePath, oldImagePath);
                }
            } catch (RuntimeException rollbackException) {
                exception.addSuppressed(rollbackException);
            }

            if (exception instanceof ProductUpdateException updateException) {
                throw updateException;
            }

            throw new ProductUpdateException(
                    "The product update failed. The previous image was restored where possible.",
                    exception
            );
        }

        // The database now points to the new image. If old-image cleanup
        // fails, report the storage problem without deleting the new image.
        if (uploadedNewImage) {
            imageStorageService.deleteImage(oldImagePath);
        }

        return true;
    }

    public boolean deleteProduct(long id) {
        ProductModel product = getProductById(id);
        int rowsDeleted = repo.deleteById(id);

        if (rowsDeleted != 1) {
            throw new ProductNotFoundException(
                    "The product no longer exists or could not be deleted."
            );
        }

        imageStorageService.deleteImage(product.imagePath());
        return true;
    }
}
'@

"src/main/java/com/example/productApp/exception/GlobalExceptionHandler.java" = @'
package com.example.productApp.exception;

import jakarta.servlet.http.HttpServletResponse;
import org.springframework.http.HttpStatus;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.ControllerAdvice;
import org.springframework.web.bind.annotation.ExceptionHandler;

@ControllerAdvice
public class GlobalExceptionHandler {

    @ExceptionHandler({
            ProductNotFoundException.class,
            CategoryNotFoundException.class
    })
    public String handleNotFound(
            RuntimeException exception,
            Model model,
            HttpServletResponse response
    ) {
        return showError(exception.getMessage(), HttpStatus.NOT_FOUND, model, response);
    }

    @ExceptionHandler({
            CategoryAlreadyExistsException.class,
            DefaultCategoryDeletionException.class
    })
    public String handleConflict(
            RuntimeException exception,
            Model model,
            HttpServletResponse response
    ) {
        return showError(exception.getMessage(), HttpStatus.CONFLICT, model, response);
    }

    @ExceptionHandler({
            InvalidImageException.class,
            IllegalArgumentException.class
    })
    public String handleBadRequest(
            RuntimeException exception,
            Model model,
            HttpServletResponse response
    ) {
        return showError(exception.getMessage(), HttpStatus.BAD_REQUEST, model, response);
    }

    @ExceptionHandler({
            CategoryNotCreatedException.class,
            CategoryDeletionException.class,
            FolderNotCreatedException.class,
            ImageStorageException.class,
            ProductNotCreatedException.class,
            ProductUpdateException.class,
            UserNotFoundException.class
    })
    public String handleApplicationFailure(
            RuntimeException exception,
            Model model,
            HttpServletResponse response
    ) {
        return showError(exception.getMessage(), HttpStatus.INTERNAL_SERVER_ERROR, model, response);
    }

    @ExceptionHandler(Exception.class)
    public String handleUnexpectedError(
            Exception exception,
            Model model,
            HttpServletResponse response
    ) {
        // Keep technical details in server logs, not in the browser.
        return showError(
                "Something went wrong. Please try again.",
                HttpStatus.INTERNAL_SERVER_ERROR,
                model,
                response
        );
    }

    private String showError(
            String message,
            HttpStatus status,
            Model model,
            HttpServletResponse response
    ) {
        response.setStatus(status.value());
        model.addAttribute("errorMessage", message);
        return "error";
    }
}
'@

"src/main/resources/templates/error.html" = @'
<!DOCTYPE html>
<html lang="en" xmlns:th="http://www.thymeleaf.org">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Something went wrong</title>
</head>
<body>
<main>
    <h1>We could not complete your request</h1>
    <p th:text="${errorMessage}">An unexpected error occurred.</p>
    <a th:href="@{/}">Return to the store</a>
</main>
</body>
</html>
'@

"src/main/resources/schema.sql" = @'
-- User table: administrator account(s).
CREATE TABLE IF NOT EXISTS user_table (
    id BIGINT GENERATED BY DEFAULT AS IDENTITY PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
);

-- Category table.
CREATE TABLE IF NOT EXISTS category_table (
    id BIGINT GENERATED BY DEFAULT AS IDENTITY PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    folder_name VARCHAR(150) NOT NULL UNIQUE
);

-- Migrate the earlier fname column to name, if this database already exists.
DO $$
BEGIN
    IF EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_name = 'category_table' AND column_name = 'fname'
    ) AND NOT EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_name = 'category_table' AND column_name = 'name'
    ) THEN
        ALTER TABLE category_table RENAME COLUMN fname TO name;
    ELSIF EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_name = 'category_table' AND column_name = 'fname'
    ) AND EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_name = 'category_table' AND column_name = 'name'
    ) THEN
        UPDATE category_table
        SET name = fname
        WHERE name IS NULL OR name = '';
        -- Preserve legacy values, but stop the old column from blocking inserts.
        ALTER TABLE category_table ALTER COLUMN fname DROP NOT NULL;
    END IF;
END $$;

-- Product table. The application uses one product name column.
CREATE TABLE IF NOT EXISTS product_table (
    id BIGINT GENERATED BY DEFAULT AS IDENTITY PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    price NUMERIC(12, 2) NOT NULL CHECK (price >= 0),
    image_path VARCHAR(500) NOT NULL,
    category_id BIGINT NOT NULL,
    CONSTRAINT fk_product_category
        FOREIGN KEY (category_id)
        REFERENCES category_table (id)
        ON DELETE RESTRICT
);

-- Keep any existing legacy pname data, but make it optional because
-- the current application writes the product name to the name column.
DO $$
BEGIN
    IF EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_name = 'product_table' AND column_name = 'pname'
    ) THEN
        ALTER TABLE product_table ALTER COLUMN pname DROP NOT NULL;
    END IF;
END $$;

-- Permanent Default category.
INSERT INTO category_table (id, name, folder_name)
VALUES (1, 'Default', 'default')
ON CONFLICT DO NOTHING;

-- Keep the category identity sequence ahead of the existing IDs.
SELECT setval(
    pg_get_serial_sequence('category_table', 'id'),
    GREATEST((SELECT COALESCE(MAX(id), 1) FROM category_table), 1)
);
'@

}

# Back up and write the reviewed Java/resource files.
foreach ($RelativePath in $Files.Keys) {
    Write-ProjectFile $RelativePath $Files[$RelativePath]
}

# Remove the unused JPA starter. This project uses JdbcTemplate, not JPA.
$PomPath = "pom.xml"
Backup-IfPresent $PomPath
$PomText = [System.IO.File]::ReadAllText((Join-Path (Get-Location) $PomPath))
$PomText = [regex]::Replace(
    $PomText,
    '(?s)\s*<dependency>\s*<groupId>org\.springframework\.boot</groupId>\s*<artifactId>spring-boot-starter-data-jpa</artifactId>\s*</dependency>',
    ''
)
[System.IO.File]::WriteAllText(
    (Join-Path (Get-Location) $PomPath),
    $PomText,
    [System.Text.UTF8Encoding]::new($false)
)
Write-Host "Updated: pom.xml (removed unused Spring Data JPA starter)" -ForegroundColor Green

Write-Host ""
Write-Host "====================================================" -ForegroundColor Cyan
Write-Host "PROJECT FIXES APPLIED" -ForegroundColor Green
Write-Host "====================================================" -ForegroundColor Cyan
Write-Host "Backup of replaced files: $BackupRoot"
Write-Host ""
Write-Host "IMPORTANT:"
Write-Host "1. Review the backup before deleting it."
Write-Host "2. schema.sql includes migration statements for the old fname/pname columns."
Write-Host "3. Database initialization runs on startup because spring.sql.init.mode=always."
Write-Host "4. Back up your PostgreSQL database before restarting the application."
Write-Host "5. Your index.html and product-form.html were not overwritten by this script."
Write-Host "6. Run a Maven clean build and test the application before using it."

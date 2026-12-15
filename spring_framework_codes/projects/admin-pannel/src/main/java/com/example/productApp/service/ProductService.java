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
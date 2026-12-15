
package com.example.productApp.service;

import com.example.productApp.dto.ProductRequestDTO;
import com.example.productApp.model.ProductModel;
import com.example.productApp.repository.ProductRepository;
import org.springframework.stereotype.Service;
import org.springframework.web.multipart.MultipartFile;

import java.util.List;
import java.util.NoSuchElementException;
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
        } catch (RuntimeException e) {
            imageStorageService.deleteImage(imagePath);
            throw e;
        }
    }

    public ProductModel getProductById(long id) {

        return repo.findById(id)
                .orElseThrow(() ->
                        new NoSuchElementException(
                                "Product was not found."
                        )
                );
    }

    public List<ProductModel> getAllProduct() {
        return repo.findAll();
    }

    public List<ProductModel> searchProduct(String text) {
        return repo.findByName(text);
    }

    public boolean updateProduct(Long id, ProductRequestDTO dto) {

        ProductModel existingProduct = getProductById(id);

        String oldImagePath = existingProduct.imagePath();
        String newImagePath = oldImagePath;

        MultipartFile newImage = dto.image();

        boolean uploadedNewImage =
                newImage != null && !newImage.isEmpty();

        boolean movedExistingImage = false;

        if (uploadedNewImage) {

            newImagePath = imageStorageService.storeImage(
                    newImage, dto.categoryId()
            );

        } else if (!Objects.equals(
                existingProduct.categoryId(), dto.categoryId())) {

            newImagePath = imageStorageService.moveImage(
                    oldImagePath, dto.categoryId()
            );

            movedExistingImage = true;
        }

        // Only database update failures should trigger image restoration.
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
                throw new IllegalStateException(
                        "Product could not be updated."
                );
            }

        } catch (RuntimeException e) {

            if (uploadedNewImage) {
                imageStorageService.deleteImage(newImagePath);

            } else if (movedExistingImage) {
                imageStorageService.restoreImage(
                        newImagePath, oldImagePath
                );
            }

            throw e;
        }

        // The database now references the new image.
        // Never delete the new image if old-image cleanup fails.
        if (uploadedNewImage) {
            imageStorageService.deleteImage(oldImagePath);
        }

        return true;
    }

    public boolean deleteProduct(long id) {

        ProductModel product = getProductById(id);

        int rowsDeleted = repo.deleteById(id);

        if (rowsDeleted == 1) {
            imageStorageService.deleteImage(product.imagePath());
            return true;
        }

        return false;
    }
}

package com.example.productApp.dto;

import com.example.productApp.model.ProductModel;
import jakarta.validation.constraints.DecimalMin;
import jakarta.validation.constraints.NotBlank;
import jakarta.validation.constraints.NotNull;
import org.springframework.web.multipart.MultipartFile;

import java.math.BigDecimal;

public record ProductRequestDTO(

        @NotBlank(message = "Please enter product name")
        String name,

        @NotBlank(message = "Please enter the description")
        String description,

        @NotNull(message = "Please enter the price")
        @DecimalMin(value = "0.01", message = "Price must be greater than zero")
        BigDecimal price,

        @NotNull(message = "Please select a category")
        Long categoryId,

        MultipartFile image

) {

    public static ProductRequestDTO fromProduct(ProductModel product) {

        return new ProductRequestDTO(
                product.name(),
                product.description(),
                product.price(),
                product.categoryId(),
                null
        );
    }
}

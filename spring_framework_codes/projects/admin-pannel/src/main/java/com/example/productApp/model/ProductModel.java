
package com.example.productApp.model;

import java.math.BigDecimal;

public record ProductModel(
        Long id,
        String name,
        String description,
        BigDecimal price,
        String imagePath,
        Long categoryId,
        String categoryName
) {
}

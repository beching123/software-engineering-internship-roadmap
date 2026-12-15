
package com.example.productApp.controller;

import com.example.productApp.dto.ProductRequestDTO;
import com.example.productApp.model.CategoryModel;
import com.example.productApp.model.ProductModel;
import com.example.productApp.service.CategoryService;
import com.example.productApp.service.ProductService;
import jakarta.validation.Valid;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.validation.BindingResult;
import org.springframework.web.bind.annotation.*;
import org.springframework.web.servlet.mvc.support.RedirectAttributes;

import java.util.List;
import java.util.Objects;

@Controller
public class ProductController {

    private static final String PRODUCT_ATTRIBUTE = "product";
    private static final String CATEGORIES_ATTRIBUTE = "categories";
    private static final String HOME_REDIRECT = "redirect:/admin/dashboard#products";

    private final ProductService productService;
    private final CategoryService categoryService;

    public ProductController(
            ProductService productService,
            CategoryService categoryService
    ) {
        this.productService = productService;
        this.categoryService = categoryService;
    }

    // One tile on the home page for each category that has products
    public record CategoryTile(String name, long count, String imagePath) {
    }

    // Display all products
    @GetMapping("/")
    public String displayAllProduct(Model model) {

        List<ProductModel> products = productService.getAllProduct();

        model.addAttribute("products", products);

        List<CategoryTile> tiles = categoryService.getAllCategories().stream()
                .map(category -> {
                    List<ProductModel> inCategory = products.stream()
                            .filter(product -> Objects.equals(category.id(), product.categoryId()))
                            .toList();

                    return new CategoryTile(
                            category.name(),
                            inCategory.size(),
                            inCategory.isEmpty() ? null : inCategory.get(0).imagePath()
                    );
                })
                .filter(tile -> tile.count() > 0)
                .toList();

        model.addAttribute("categoryTiles", tiles);

        return "index";
    }

    // Display a single product
    @GetMapping("/products/{id}")
    public String getProductById(
            @PathVariable Long id,
            Model model
    ) {

        ProductModel product = productService.getProductById(id);

        model.addAttribute(PRODUCT_ATTRIBUTE, product);

        // Other products from the same category
        model.addAttribute("related", productService.getAllProduct().stream()
                .filter(other -> !Objects.equals(other.id(), product.id()))
                .filter(other -> Objects.equals(other.categoryId(), product.categoryId()))
                .limit(4)
                .toList());

        return "product-details";
    }

    // The admin product list lives on the dashboard
    @GetMapping("/admin/products")
    public String adminProducts() {
        return "redirect:/admin/dashboard#products";
    }

    // Display the add-product form
    @GetMapping("/admin/products/new")
    public String addProduct(Model model) {

        model.addAttribute(
                "productRequest",
                new ProductRequestDTO(null, null, null, null, null)
        );

        model.addAttribute(
                CATEGORIES_ATTRIBUTE,
                categoryService.getAllCategories()
        );

        return "product-form";
    }

    // Receive and save a new product
    @PostMapping("/admin/products")
    public String receiveProducts(
            @Valid @ModelAttribute("productRequest") ProductRequestDTO dto,
            BindingResult bindingResult,
            Model model,
            RedirectAttributes redirectAttributes
    ) {

        if (bindingResult.hasErrors()) {

            model.addAttribute(
                    CATEGORIES_ATTRIBUTE,
                    categoryService.getAllCategories()
            );

            return "product-form";
        }

        productService.createProduct(dto);
        redirectAttributes.addFlashAttribute("successMessage", "Product created successfully.");

        return HOME_REDIRECT;
    }

    // Display the edit-product form
    @GetMapping("/admin/products/{id}/edit")
    public String editProduct(
            @PathVariable Long id,
            Model model
    ) {

        ProductModel product = productService.getProductById(id);

        model.addAttribute(
                "productRequest",
                ProductRequestDTO.fromProduct(product)
        );

        model.addAttribute(PRODUCT_ATTRIBUTE, product);

        model.addAttribute(
                CATEGORIES_ATTRIBUTE,
                categoryService.getAllCategories()
        );

        return "product-form";
    }

    // Update an existing product
    @PostMapping("/admin/products/{id}")
    public String updateProduct(
            @PathVariable Long id,
            @Valid @ModelAttribute("productRequest") ProductRequestDTO dto,
            BindingResult bindingResult,
            Model model,
            RedirectAttributes redirectAttributes
    ) {

        if (bindingResult.hasErrors()) {

            ProductModel product = productService.getProductById(id);

            model.addAttribute(PRODUCT_ATTRIBUTE, product);

            model.addAttribute(
                    CATEGORIES_ATTRIBUTE,
                    categoryService.getAllCategories()
            );

            return "product-form";
        }

        productService.updateProduct(id, dto);
        redirectAttributes.addFlashAttribute("successMessage", "Product updated successfully.");

        return HOME_REDIRECT;
    }

    // Delete a product
    @PostMapping("/admin/products/{id}/delete")
    public String deleteProduct(@PathVariable Long id, RedirectAttributes redirectAttributes) {

        productService.deleteProduct(id);
        redirectAttributes.addFlashAttribute("successMessage", "Product deleted successfully.");

        return HOME_REDIRECT;
    }
}

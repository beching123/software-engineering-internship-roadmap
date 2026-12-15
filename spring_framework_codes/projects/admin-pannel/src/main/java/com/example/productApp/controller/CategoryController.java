
package com.example.productApp.controller;

import com.example.productApp.service.CategoryService;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.PathVariable;
import org.springframework.web.bind.annotation.RequestParam;
import org.springframework.web.servlet.mvc.support.RedirectAttributes;

@Controller
public class CategoryController {

    private final CategoryService categoryService;

    public CategoryController(CategoryService categoryService) {
        this.categoryService = categoryService;
    }

    // Display all categories
    @GetMapping("/admin/categories")
    public String showCategories(Model model) {

        model.addAttribute(
                "categories",
                categoryService.getAllCategories()
        );

        return "admin/categories";
    }

    // Create a new category
    @PostMapping("/admin/categories")
    public String createCategory(
            @RequestParam("name") String name,
            RedirectAttributes redirectAttributes
    ) {

        categoryService.createCategory(name);

        redirectAttributes.addFlashAttribute(
                "successMessage",
                "Category created successfully."
        );

        return "redirect:/admin/categories";
    }

    // Delete a category
    @PostMapping("/admin/categories/{id}/delete")
    public String deleteCategory(
            @PathVariable Long id,
            RedirectAttributes redirectAttributes
    ) {

        categoryService.deleteCategory(id);

        redirectAttributes.addFlashAttribute(
                "successMessage",
                "Category deleted successfully."
        );

        return "redirect:/admin/categories";
    }
}

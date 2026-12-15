
package com.example.productApp.controller;

import com.example.productApp.service.CategoryService;
import com.example.productApp.service.ProductService;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.security.core.Authentication;

@Controller
public class AuthController {

    private final ProductService productService;
    private final CategoryService categoryService;

    public AuthController(ProductService productService, CategoryService categoryService) {
        this.productService = productService;
        this.categoryService = categoryService;
    }

    @GetMapping("/login")
    public String login(Model model) {
        return "login";
    }


    @GetMapping("/admin/dashboard")
    public String dashboard(
            Model model,
            org.springframework.security.core.Authentication authentication
    ) {
        model.addAttribute("adminUsername", authentication.getName());

        var products = productService.getAllProduct();
        model.addAttribute("products", products);
        model.addAttribute("totalProducts", products.size());
        model.addAttribute("totalCategories", categoryService.getAllCategories().size());

        return "admin/admin-dashboard";
    }

}

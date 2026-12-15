package com.example.productApp.exception;

import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.ControllerAdvice;
import org.springframework.web.bind.annotation.ExceptionHandler;
import org.springframework.web.servlet.mvc.support.RedirectAttributes;

@ControllerAdvice
public class GlobalExceptionHandler {

    @ExceptionHandler(ProductNotFoundException.class)
    public String handleProductNotFound(
            ProductNotFoundException exception,
            Model model) {
        model.addAttribute("errorMessage", exception.getMessage());
        return "error";
    }

    @ExceptionHandler(CategoryNotFoundException.class)
    public String handleCategoryNotFound(
            CategoryNotFoundException exception,
            Model model) {
        model.addAttribute("errorMessage", exception.getMessage());
        return "error";
    }

    @ExceptionHandler({
        CategoryAlreadyExistsException.class,
        CategoryNotCreatedException.class,
        CategoryDeletionException.class,
        DefaultCategoryDeletionException.class,
        ProductNotCreatedException.class,
        ProductUpdateException.class,
        InvalidImageException.class,
        ImageStorageException.class
    })
    public String handleApplicationErrors(
            RuntimeException exception,
            Model model) {
        model.addAttribute("errorMessage", exception.getMessage());
        return "error";
    }
}

package com.example.productApp.exception;

import jakarta.servlet.http.HttpServletResponse;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;
import org.springframework.http.HttpStatus;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.ControllerAdvice;
import org.springframework.web.bind.annotation.ExceptionHandler;

@ControllerAdvice
public class GlobalExceptionHandler {

    private static final Logger log = LoggerFactory.getLogger(GlobalExceptionHandler.class);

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
        log.error("Application failure", exception);
        return showError(exception.getMessage(), HttpStatus.INTERNAL_SERVER_ERROR, model, response);
    }

    @ExceptionHandler(Exception.class)
    public String handleUnexpectedError(
            Exception exception,
            Model model,
            HttpServletResponse response
    ) {
        // Keep technical details in server logs, not in the browser.
        log.error("Unexpected error", exception);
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

$PackagePath = "src/main/java/com/example/productApp/exception"

New-Item -ItemType Directory -Path $PackagePath -Force | Out-Null

$Files = @{

"CategoryAlreadyExistsException.java" = @'
package com.example.productApp.exception;

public class CategoryAlreadyExistsException extends RuntimeException {
    public CategoryAlreadyExistsException(String message) {
        super(message);
    }

    public CategoryAlreadyExistsException(String message, Throwable cause) {
        super(message, cause);
    }
}
'@

"CategoryNotFoundException.java" = @'
package com.example.productApp.exception;

public class CategoryNotFoundException extends RuntimeException {
    public CategoryNotFoundException(String message) {
        super(message);
    }
}
'@

"CategoryNotCreatedException.java" = @'
package com.example.productApp.exception;

public class CategoryNotCreatedException extends RuntimeException {
    public CategoryNotCreatedException(String message) {
        super(message);
    }

    public CategoryNotCreatedException(String message, Throwable cause) {
        super(message, cause);
    }
}
'@

"CategoryDeletionException.java" = @'
package com.example.productApp.exception;

public class CategoryDeletionException extends RuntimeException {
    public CategoryDeletionException(String message) {
        super(message);
    }

    public CategoryDeletionException(String message, Throwable cause) {
        super(message, cause);
    }
}
'@

"DefaultCategoryDeletionException.java" = @'
package com.example.productApp.exception;

public class DefaultCategoryDeletionException extends RuntimeException {
    public DefaultCategoryDeletionException(String message) {
        super(message);
    }
}
'@

"ProductNotFoundException.java" = @'
package com.example.productApp.exception;

public class ProductNotFoundException extends RuntimeException {
    public ProductNotFoundException(String message) {
        super(message);
    }
}
'@

"ProductNotCreatedException.java" = @'
package com.example.productApp.exception;

public class ProductNotCreatedException extends RuntimeException {
    public ProductNotCreatedException(String message) {
        super(message);
    }

    public ProductNotCreatedException(String message, Throwable cause) {
        super(message, cause);
    }
}
'@

"ProductUpdateException.java" = @'
package com.example.productApp.exception;

public class ProductUpdateException extends RuntimeException {
    public ProductUpdateException(String message) {
        super(message);
    }

    public ProductUpdateException(String message, Throwable cause) {
        super(message, cause);
    }
}
'@

"InvalidImageException.java" = @'
package com.example.productApp.exception;

public class InvalidImageException extends RuntimeException {
    public InvalidImageException(String message) {
        super(message);
    }
}
'@

"ImageStorageException.java" = @'
package com.example.productApp.exception;

public class ImageStorageException extends RuntimeException {
    public ImageStorageException(String message) {
        super(message);
    }

    public ImageStorageException(String message, Throwable cause) {
        super(message, cause);
    }
}
'@

"GlobalExceptionHandler.java" = @'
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
'@

}


foreach ($File in $Files.Keys) {
    $Path = Join-Path $PackagePath $File

    Set-Content -Path $Path -Value $Files[$File] -Encoding UTF8

    Write-Host "CREATED / UPDATED: $File" -ForegroundColor Green
}

Write-Host ""
Write-Host "All 11 exception files have been created or updated." -ForegroundColor Cyan
Write-Host "Location: $PackagePath"

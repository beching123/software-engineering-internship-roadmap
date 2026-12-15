package com.example.productApp.exception;

public class FolderNotCreatedException extends RuntimeException {
    public FolderNotCreatedException(String message, Throwable cause) {
        super(message, cause);
    }
}

package com.example.library.book.model;

public record Book(Long id,
                   String isbn,
                   String title,
                   String author,
                   int availableCopies
) {
}

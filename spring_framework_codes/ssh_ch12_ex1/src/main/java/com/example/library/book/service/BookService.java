package com.example.library.book.service;

import java.util.List;

import com.example.library.book.exception.BookNotFoundException;
import com.example.library.book.model.Book;
import com.example.library.book.repository.BookRepository;
import org.springframework.stereotype.Service;

@Service
public class BookService {
    private final BookRepository repository;

    public BookService(BookRepository repository) {
        this.repository = repository;
    }

    public long register(String isbn, String title, String author, int copies) {
        if (copies < 0) throw new IllegalArgumentException("Copies cannot be negative");
        return repository.create(isbn, title, author, copies);
    }

    public Book getRequired(long id) {
        return repository.findById(id)
                .orElseThrow(() -> new BookNotFoundException(id));
    }

    public List<Book> search(String term) {
        return repository.searchByTitle(term);
    }

    public void updateCopies(long id, int copies) {
        if (copies < 0) throw new IllegalArgumentException("Copies cannot be negative");
        if (!repository.updateCopies(id, copies)) throw new BookNotFoundException(id);
    }

    public void delete(long id) {
        if (repository.deleteById(id) != 1) throw new BookNotFoundException(id);
    }
}
package com.example.library.book.controller;

import java.net.URI;
import java.util.List;

import com.example.library.book.model.Book;
import com.example.library.book.service.BookService;
import org.springframework.http.ResponseEntity;
import org.springframework.web.bind.annotation.*;

@RestController
@RequestMapping("/books")
public class BookController {
    private final BookService service;

    public BookController(BookService service) {
        this.service = service;
    }

    @PostMapping
    public ResponseEntity<Book> create(@RequestBody CreateBookRequest request) {
        long id = service.register(request.isbn(), request.title(), request.author(), request.copies());
        Book created = service.getRequired(id);
        return ResponseEntity.created(URI.create("/books/" + id)).body(created);
    }

    @GetMapping("/{id}")
    public Book find(@PathVariable("id") long id) {
        return service.getRequired(id);
    }

    @GetMapping
    public List<Book> search(@RequestParam(name = "title", defaultValue = "") String title) {
        return service.search(title);
    }

    @PatchMapping("/{id}/copies")
    public ResponseEntity<Void> updateCopies(@PathVariable("id") long id, @RequestBody UpdateCopiesRequest request) {
        service.updateCopies(id, request.copies());
        return ResponseEntity.noContent().build();
    }

    @DeleteMapping("/{id}")
    public ResponseEntity<Void> delete(@PathVariable("id") long id) {
        service.delete(id);
        return ResponseEntity.noContent().build();
    }

    public record CreateBookRequest(String isbn, String title, String author, int copies) {
    }

    public record UpdateCopiesRequest(int copies) {
    }
}
// Add a @RestControllerAdvice in the exercise to map
// BookNotFoundException to 404 and invalid input to 400
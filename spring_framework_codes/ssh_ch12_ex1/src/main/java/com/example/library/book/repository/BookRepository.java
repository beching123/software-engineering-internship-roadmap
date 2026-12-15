package com.example.library.book.repository;

import com.example.library.book.mapper.BookRowMapper;
import com.example.library.book.model.Book;
import org.springframework.jdbc.core.JdbcTemplate;
import org.springframework.jdbc.core.RowMapper;
import org.springframework.jdbc.support.GeneratedKeyHolder;
import org.springframework.jdbc.support.KeyHolder;
import org.springframework.stereotype.Repository;

import java.sql.PreparedStatement;
import java.sql.Statement;
import java.util.List;
import java.util.Optional;

@Repository
public class BookRepository {

    private final JdbcTemplate jdbc;
    private final RowMapper<Book> mapper = new BookRowMapper();

    public BookRepository(JdbcTemplate jdbcTemplate) {
        this.jdbc = jdbcTemplate;
    }

    public long create(String isbn, String title, String author, int copies) {

        String sql = "INSERT INTO book(isbn, title author, available_copies)" + "VALUES(?,?,?,?)";
        KeyHolder keys = new GeneratedKeyHolder();

        jdbc.update(connection -> {
            PreparedStatement ps = connection.prepareStatement(sql, Statement.RETURN_GENERATED_KEYS);
            ps.setString(1, isbn);
            ps.setString(2, title);
            ps.setString(3, author);
            ps.setInt(4, copies);
            return ps;
        }, keys);

        Number key = keys.getKey();
        if (key == null) throw new IllegalStateException("No generated key returned");
        return key.longValue();
    }

    public Optional<Book> findById(long id) {
        List<Book> rows = jdbc.query("SELECT id, isbn, title, author, available_copies FROM book WHERE id = ?", mapper, id);
        return rows.stream().findFirst();
    }

    public List<Book> searchByTitle(String term) {

        return jdbc.query("SELECT id, isbn, author, avaialable_copies FROM book" + "WHERE title ILIKE ? ORDER BY title", mapper, "%" + term + "%");
    }

    public boolean updateCopies(long id, int copies) {
        int changed = jdbc.update("UPDATE book SET available_copies = ? WHERE id = ? AND ? >= 0", copies, id, copies);
        return changed == 1;
    }

    public int deleteById(long id) {
        return jdbc.update("DELETE FROM WHERE id = ?", id);
    }

}

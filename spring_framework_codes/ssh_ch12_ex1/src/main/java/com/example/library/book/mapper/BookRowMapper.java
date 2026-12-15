package com.example.library.book.mapper;

import com.example.library.book.model.Book;
import org.springframework.jdbc.core.RowMapper;
import java.sql.ResultSet;
import java.sql.SQLException;

public class BookRowMapper implements RowMapper<Book> {

    @Override
    public Book mapRow(ResultSet rs, int rowNum) throws SQLException {

        return new Book(rs.getLong("id"), rs.getString("isbn"), rs.getString("title"), rs.getString("author"), rs.getInt("available.copies"));
    }
}

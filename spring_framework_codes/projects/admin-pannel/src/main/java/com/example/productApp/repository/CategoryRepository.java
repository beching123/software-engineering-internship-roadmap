package com.example.productApp.repository;

import com.example.productApp.mapper.CategoryRowMapper;
import com.example.productApp.model.CategoryModel;
import org.springframework.jdbc.core.JdbcTemplate;
import org.springframework.jdbc.support.GeneratedKeyHolder;
import org.springframework.jdbc.support.KeyHolder;
import org.springframework.stereotype.Repository;

import java.sql.PreparedStatement;
import java.sql.Statement;
import java.util.List;
import java.util.Optional;

@Repository
public class CategoryRepository {

    private final JdbcTemplate jdbc;
    private final CategoryRowMapper categoryRowMapper = new CategoryRowMapper();

    public CategoryRepository(JdbcTemplate jdbc) {
        this.jdbc = jdbc;
    }

    public Long create(String name, String folderName) {
        String sql = """
                INSERT INTO category_table (name, folder_name)
                VALUES (?, ?)
                """;

        KeyHolder keys = new GeneratedKeyHolder();

        jdbc.update(connection -> {
            PreparedStatement statement = connection.prepareStatement(
                    sql, new String[]{"id"}
            );
            statement.setString(1, name);
            statement.setString(2, folderName);
            return statement;
        }, keys);

        Number key = keys.getKey();
        if (key == null) {
            throw new IllegalStateException("The database did not return a category ID.");
        }

        return key.longValue();
    }

    public Optional<CategoryModel> findById(Long id) {
        String sql = """
                SELECT id, name, folder_name
                FROM category_table
                WHERE id = ?
                """;

        List<CategoryModel> rows = jdbc.query(sql, categoryRowMapper, id);
        return rows.stream().findFirst();
    }

    public List<CategoryModel> findAll() {
        String sql = """
                SELECT id, name, folder_name
                FROM category_table
                ORDER BY name
                """;

        return jdbc.query(sql, categoryRowMapper);
    }

    public Optional<CategoryModel> findByName(String name) {
        String sql = """
                SELECT id, name, folder_name
                FROM category_table
                WHERE LOWER(name) = LOWER(?)
                """;

        List<CategoryModel> rows = jdbc.query(sql, categoryRowMapper, name);
        return rows.stream().findFirst();
    }

    public int deleteById(Long id) {
        return jdbc.update(
                "DELETE FROM category_table WHERE id = ?",
                id
        );
    }
}
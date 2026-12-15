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

    public JdbcTemplate jdbc;
    public CategoryRowMapper categoryRowMapper;

    public CategoryRepository(JdbcTemplate jdbc) {
        this.jdbc = jdbc;
    }

    // create a category
    public Long create(String name, String folderName) {

        String sql = "INSERT INTO category_table (name, folderName)" +
                "VALUES (?, ?)";

        KeyHolder keys = new GeneratedKeyHolder();

        jdbc.update(connection -> {

            PreparedStatement ps = connection.prepareStatement(sql, Statement.RETURN_GENERATED_KEYS);

            ps.setString(1, name);
            ps.setString(2, folderName);

            return ps;

        }, keys);

        Number key = keys.getKey();

        if (key == null) throw new IllegalStateException("No generated key returned!");
        return key.longValue();
    }

    // find a category by id
    public Optional<CategoryModel> findById(Long id) {

        List<CategoryModel> rows = jdbc.query("SELECT id, name, folder_name WHERE id = ?", categoryRowMapper, id);

        return rows.stream().findFirst();
    }

    // find all categories
    public List<CategoryModel> findAll() {
        return jdbc.query("SELECT * FROM category_table", categoryRowMapper);
    }

    // find by name of the category
    public Optional<CategoryModel> findByName(String text) {

        List<CategoryModel> rows = jdbc.query("SELECT id, name, folder_name WHERE name = ?", categoryRowMapper, "%" + text + "%");

        return rows.stream().findFirst();
    }

    // delete a repository by id
    public int deleteById(Long id) {

        return jdbc.update("DELETE FROM category_table WHERE id = ?", id);
    }
}

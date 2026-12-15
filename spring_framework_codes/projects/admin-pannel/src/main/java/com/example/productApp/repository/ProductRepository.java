
package com.example.productApp.repository;

import com.example.productApp.mapper.ProductRowMapper;
import com.example.productApp.model.ProductModel;
import org.springframework.jdbc.core.JdbcTemplate;
import org.springframework.jdbc.core.RowMapper;
import org.springframework.jdbc.support.GeneratedKeyHolder;
import org.springframework.jdbc.support.KeyHolder;
import org.springframework.stereotype.Repository;

import java.math.BigDecimal;
import java.sql.PreparedStatement;
import java.sql.Statement;
import java.util.List;
import java.util.Optional;

@Repository
public class ProductRepository {

    private final RowMapper<ProductModel> productModelRowMapper =
            new ProductRowMapper();

    private final JdbcTemplate jdbc;

    public ProductRepository(JdbcTemplate jdbc) {
        this.jdbc = jdbc;
    }

    // Save a new product
    public long create(
            String name,
            String description,
            BigDecimal price,
            String imagePath,
            Long categoryId
    ) {

        String sql = """
                INSERT INTO product_table
                (name, description, price, image_path, category_id)
                VALUES (?, ?, ?, ?, ?)
                """;

        KeyHolder keys = new GeneratedKeyHolder();

        jdbc.update(connection -> {
            PreparedStatement ps = connection.prepareStatement(
                    sql, new String[]{"id"}
            );

            ps.setString(1, name);
            ps.setString(2, description);
            ps.setBigDecimal(3, price);
            ps.setString(4, imagePath);
            ps.setLong(5, categoryId);

            return ps;
        }, keys);

        Number key = keys.getKey();

        if (key == null) {
            throw new IllegalStateException("No generated key returned.");
        }

        return key.longValue();
    }

    // Find a product by ID, including its category name
    public Optional<ProductModel> findById(Long id) {

        String sql = """
                SELECT
                    p.id,
                    p.name,
                    p.description,
                    p.price,
                    p.image_path,
                    p.category_id,
                    c.name AS category_name
                FROM product_table p
                JOIN category_table c
                    ON p.category_id = c.id
                WHERE p.id = ?
                """;

        List<ProductModel> rows =
                jdbc.query(sql, productModelRowMapper, id);

        return rows.stream().findFirst();
    }

    // Search products by name, including their category names
    public List<ProductModel> findByName(String term) {

        String sql = """
                SELECT
                    p.id,
                    p.name,
                    p.description,
                    p.price,
                    p.image_path,
                    p.category_id,
                    c.name AS category_name
                FROM product_table p
                JOIN category_table c
                    ON p.category_id = c.id
                WHERE p.name ILIKE ?
                ORDER BY p.name
                """;

        return jdbc.query(
                sql,
                productModelRowMapper,
                "%" + term + "%"
        );
    }

    // Delete a product by ID
    public int deleteById(long id) {

        String sql = "DELETE FROM product_table WHERE id = ?";

        return jdbc.update(sql, id);
    }

    // Update an existing product
    public int updateById(
            long id,
            String upName,
            String upDescription,
            BigDecimal upPrice,
            String upImagePath,
            Long upCategoryId
    ) {

        String sql = """
                UPDATE product_table
                SET name = ?,
                    description = ?,
                    price = ?,
                    image_path = ?,
                    category_id = ?
                WHERE id = ?
                """;

        return jdbc.update(
                sql,
                upName,
                upDescription,
                upPrice,
                upImagePath,
                upCategoryId,
                id
        );
    }

    // Retrieve all products, including their category names
    public List<ProductModel> findAll() {

        String sql = """
                SELECT
                    p.id,
                    p.name,
                    p.description,
                    p.price,
                    p.image_path,
                    p.category_id,
                    c.name AS category_name
                FROM product_table p
                JOIN category_table c
                    ON p.category_id = c.id
                """;

        return jdbc.query(sql, productModelRowMapper);
    }
}


package com.example.productApp.mapper;

import com.example.productApp.model.ProductModel;
import org.springframework.jdbc.core.RowMapper;

import java.sql.ResultSet;
import java.sql.SQLException;

public class ProductRowMapper implements RowMapper<ProductModel> {

    @Override
    public ProductModel mapRow(ResultSet rs, int rowNum) throws SQLException {

        return new ProductModel(
                rs.getLong("id"),
                rs.getString("name"),
                rs.getString("description"),
                rs.getBigDecimal("price"),
                rs.getString("image_path"),
                rs.getLong("category_id"),
                rs.getString("category_name")
        );
    }
}

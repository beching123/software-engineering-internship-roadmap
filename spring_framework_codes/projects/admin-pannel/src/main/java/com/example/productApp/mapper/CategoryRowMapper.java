package com.example.productApp.mapper;

import com.example.productApp.model.CategoryModel;
import org.springframework.jdbc.core.RowMapper;

import java.sql.ResultSet;
import java.sql.SQLException;

public class CategoryRowMapper implements RowMapper<CategoryModel> {

    @Override
    public CategoryModel mapRow(ResultSet rs, int rowNum) throws SQLException {
        return new CategoryModel(
                rs.getLong("id"),
                rs.getString("name"),
                rs.getString("folder_name")
        );
    }
}
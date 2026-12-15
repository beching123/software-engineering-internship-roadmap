
package com.example.productApp.repository;

import com.example.productApp.mapper.UserRowMapper;
import com.example.productApp.model.UserModel;
import org.springframework.jdbc.core.JdbcTemplate;
import org.springframework.jdbc.core.RowMapper;
import org.springframework.stereotype.Repository;

import java.util.List;
import java.util.Optional;

@Repository
public class UserRepository {

    private final JdbcTemplate jdbc;
    private final RowMapper<UserModel> userRowMapper = new UserRowMapper();

    public UserRepository(JdbcTemplate jdbc) {
        this.jdbc = jdbc;
    }

    public Optional<UserModel> findByUsername(String username) {
        String sql = """
                SELECT id, username, email, password
                FROM user_table
                WHERE username = ?
                """;

        List<UserModel> users = jdbc.query(sql, userRowMapper, username);
        return users.stream().findFirst();
    }

    public int createUser(String username, String email, String encodedPassword) {
        String sql = """
                INSERT INTO user_table (username, email, password)
                VALUES (?, ?, ?)
                """;

        return jdbc.update(sql, username, email, encodedPassword);
    }
}

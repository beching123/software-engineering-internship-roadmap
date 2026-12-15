package com.example.contact.repository;

import com.example.contact.model.Contact;
import org.springframework.jdbc.core.JdbcTemplate;
import org.springframework.jdbc.support.GeneratedKeyHolder;
import org.springframework.jdbc.support.KeyHolder;
import org.springframework.stereotype.Repository;

import java.sql.PreparedStatement;
import java.sql.Statement;

@Repository
public class ContactRepository {

    private final JdbcTemplate jdbc;

    public ContactRepository(JdbcTemplate jdbc) {
        this.jdbc = jdbc;
    }

    // Insert contact details into the database
    public long create(Contact contact) {

        String sql = "INSERT INTO contact(uname, email, phone, message) " +
                "VALUES(?,?,?,?)";

        KeyHolder keys = new GeneratedKeyHolder();

        jdbc.update(connection -> {

            PreparedStatement ps = connection.prepareStatement(
                    sql,
                    Statement.RETURN_GENERATED_KEYS
            );

            ps.setString(1, contact.name());
            ps.setString(2, contact.email());
            ps.setString(3, contact.phone());
            ps.setString(4, contact.message());

            return ps;

        }, keys);

        // Retrieve the generated ID specifically
        Number key = (Number) keys.getKeys().get("id");

        if (key == null) {
            throw new IllegalStateException("No generated key returned");
        }

        return key.longValue();
    }
}

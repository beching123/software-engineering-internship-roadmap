package com.example.contact.rowmapper;

import java.sql.ResultSet;
import java.sql.SQLException;

import com.example.contact.model.Contact;
import org.springframework.jdbc.core.RowMapper;


public class ContactRowMapper implements RowMapper<Contact> {

    @Override
    public Contact mapRow(ResultSet rs, int rowNum) throws SQLException {

        return
                new Contact(
                        rs.getString("name"),
                        rs.getString("email"),
                        rs.getString("phone"),
                        rs.getString("message")
                );
    }
}

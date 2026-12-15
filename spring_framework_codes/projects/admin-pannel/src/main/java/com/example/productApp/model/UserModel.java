
package com.example.productApp.model;

public record UserModel(
        Long id,
        String username,
        String email,
        String password
) {
}

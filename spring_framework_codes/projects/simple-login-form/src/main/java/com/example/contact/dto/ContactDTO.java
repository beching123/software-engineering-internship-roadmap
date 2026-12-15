package com.example.contact.dto;

import jakarta.validation.constraints.Email;
import jakarta.validation.constraints.NotBlank;
import jakarta.validation.constraints.Pattern;

public record ContactDTO(
        @NotBlank(message = "Please enter your name") String uname,
        @NotBlank(message = "Please enter you email")
        @Email(message = "Please enter a valid email address") String email,
        @NotBlank(message = "please enter your phone number")
        @Pattern(regexp = "^(\\+237)?\\d{9}$", message = "please enter a valid phone number") String phone,
        @NotBlank(message = "please enter a valid phone number") String message) {

}

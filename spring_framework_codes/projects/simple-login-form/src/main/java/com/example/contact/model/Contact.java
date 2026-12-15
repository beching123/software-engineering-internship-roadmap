package com.example.contact.model;

import org.springframework.stereotype.Component;


public record Contact (String name, String email, String phone, String message) { }

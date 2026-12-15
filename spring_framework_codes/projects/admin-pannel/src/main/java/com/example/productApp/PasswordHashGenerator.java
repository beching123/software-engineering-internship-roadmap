
package com.example.productApp;

import org.springframework.security.crypto.bcrypt.BCryptPasswordEncoder;

import java.util.Scanner;

public class PasswordHashGenerator {

    public static void main(String[] args) {
        Scanner scanner = new Scanner(System.in);
        BCryptPasswordEncoder encoder = new BCryptPasswordEncoder();

        System.out.print("Enter your administrator password: ");
        String password = scanner.nextLine();

        String encodedPassword = encoder.encode(password);

        System.out.println("\nYour BCrypt password hash:");
        System.out.println(encodedPassword);

        scanner.close();
    }
}


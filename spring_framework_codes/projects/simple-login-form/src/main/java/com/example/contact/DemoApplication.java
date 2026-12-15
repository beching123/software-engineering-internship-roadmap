package com.example.contact;

import org.springframework.boot.SpringApplication;
import org.springframework.boot.autoconfigure.SpringBootApplication;

@SpringBootApplication
public class DemoApplication {

    // testing to see whether the environment password for google verification is accessible
    public static void main(String[] args) {
        System.out.println(
                "GMAIL_APP_PASSWORD loaded: " +
                        (System.getenv("GMAIL_APP_PASSWORD") != null)
        );
        SpringApplication.run(DemoApplication.class, args);
    }

}

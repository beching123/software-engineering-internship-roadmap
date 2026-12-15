package com.example.demo.processor;

import org.springframework.stereotype.Component;
import org.springframework.web.context.annotation.RequestScope;



@Component
@RequestScope
public class LoginProcessor {

    private String username;
    private String passwords;

    public boolean login() {
        String username = this.getUsername();
        String passwords = this.getPasswords();

        return "natalie".equals(username) && "password".equals(passwords);
    }

    // setters and getters code
    public void setUsername(String username) {
        this.username = username;
    }

    public void setPasswords(String passwords) {
        this.passwords = passwords;
    }

    public String getUsername() {
        return username;
    }

    public String getPasswords() {
        return passwords;
    }
}

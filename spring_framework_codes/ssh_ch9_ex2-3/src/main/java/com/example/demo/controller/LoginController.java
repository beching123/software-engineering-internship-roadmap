package com.example.demo.controller;

import com.example.demo.processor.LoginProcessor;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestParam;

@Controller
public class LoginController {

    private final LoginProcessor loginProcessor;

    public LoginController(LoginProcessor loginProcessor) {
        this.loginProcessor = loginProcessor;
    }


    @GetMapping("/")
    public String loginGet() {
        return "login.html";
    }

    @PostMapping("/")
    public String loginPost(@RequestParam String username, @RequestParam String passwords, Model model) {
        /*boolean loggedIn = false;

        if (loggedIn) {
            model.addAttribute("message", "You are now logged in.");
        } else {
            model.addAttribute("message", "Login failed!");


        return "login.html";

    }*/

        loginProcessor.setUsername(username);
        loginProcessor.setPasswords(passwords);
        boolean loggedIn = loginProcessor.login();

        if (loggedIn) {
            // model.addAttribute("message", "You are now logged in.");
            return "redirect:/main";
        } //else {
        //model.addAttribute("message", "Login failed!");
        //}
        model.addAttribute("message", "Login failed!");
        return "login.html";
    }
}

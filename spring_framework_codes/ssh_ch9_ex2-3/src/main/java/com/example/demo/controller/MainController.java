package com.example.demo.controller;

import com.example.demo.processor.LoginProcessor;
import com.example.demo.service.LoggedUserManagementService;
import com.example.demo.service.LoginCountService;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.RequestParam;

@Controller
public class MainController {

    /*

    public MainController(LoggedUserManagementService loggedUserManagementService) {
        this.loggedUserManagementService = loggedUserManagementService;
    }

    /*
    @GetMapping("/main")
    public String home() {
        String username = loggedUserManagementService.getUsername();

        if (username == null) {
            return "redirect:/";
        }

        return "main.html";
    }
*/

    private final LoginProcessor loginProcessor;
    private final LoginCountService loginCountService;
    private final LoggedUserManagementService loggedUserManagementService;

    public MainController(LoginProcessor loginProcessor, LoginCountService loginCountService, LoggedUserManagementService loggedUserManagementService) {
        this.loginProcessor = loginProcessor;
        this.loginCountService = loginCountService;
        this.loggedUserManagementService = loggedUserManagementService;
    }

    @GetMapping("/main")
    public String home(@RequestParam(required = false) String logout, Model model) {

        if (logout != null) {
            loggedUserManagementService.setUsername(null);
        }

        String username = loggedUserManagementService.getUsername();
        int count = loginCountService.getCount();


        if (username == null) {
            return "redirect:/";
        }

        model.addAttribute("username", username);
        model.addAttribute("loginCount", count);

        return "main.html";
    }
}

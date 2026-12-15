package com.example.demo.controller;


import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.RestController;

//@Controller
@RestController // ssh_ch10_ex2
public class HelloController {

    @GetMapping("/hello")
    //@ResponseBody // ssh_ch10_ex1
    public String hello() {
        return "Hello";
    }

    @GetMapping("/ciao")
    //@ResponseBody ssh_ch10_ex1
    public String ciao() {
        return "Ciao";
    }
}

package com.example.shop.payment.controller;

import com.example.shop.payment.dto.PaymentRequest;
import com.example.shop.payment.dto.PaymentResponse;
import com.example.shop.payment.service.PaymentService;
import org.springframework.http.ResponseEntity;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PathVariable;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestBody;
import org.springframework.web.bind.annotation.RequestMapping;
import org.springframework.web.bind.annotation.RestController;

import java.net.URI;

@RestController
@RequestMapping("/payments")
public class PaymentController {

    private final PaymentService paymentService;

    public PaymentController(PaymentService paymentService) {
        this.paymentService = paymentService;
    }

    @PostMapping
    public ResponseEntity<PaymentResponse> createPayment(@RequestBody PaymentRequest request) {

        PaymentResponse payment = paymentService.processPayment(request);
        URI location = URI.create("/payments/" + payment.paymentId());
        return ResponseEntity.created(location).body(payment);
    }

    @GetMapping("/{paymentId}")
    public PaymentResponse getPayment(@PathVariable("paymentId") String paymentId) {

        return paymentService.findPayment(paymentId);
    }
}
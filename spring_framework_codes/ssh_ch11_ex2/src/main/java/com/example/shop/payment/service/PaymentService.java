package com.example.shop.payment.service;

import com.example.shop.payment.dto.PaymentRequest;
import com.example.shop.payment.dto.PaymentResponse;
import com.example.shop.payment.exception.NotEnoughMoneyException;
import com.example.shop.payment.exception.PaymentNotFoundException;
import org.springframework.stereotype.Service;

import java.math.BigDecimal;
import java.util.Locale;
import java.util.Map;
import java.util.UUID;
import java.util.concurrent.ConcurrentHashMap;


@Service
public class PaymentService {

    private static final BigDecimal LIMIT = new BigDecimal("500000");

    private final Map<String, PaymentResponse> payments = new ConcurrentHashMap<>();

    public PaymentResponse processPayment(PaymentRequest request) {

        if (request.amount().compareTo(LIMIT) > 0) {
            throw new NotEnoughMoneyException();
        }
        String paymentId = "PAY-" + UUID.randomUUID().toString().substring(0, 8).toUpperCase();
        PaymentResponse payment = new PaymentResponse(paymentId, request.orderId(), request.amount(), request.currency(), "APPROVED");
        payments.put(paymentId, payment);

        return payment;
    }

    public PaymentResponse findPayment(String paymentId) {
        PaymentResponse payment = payments.get(paymentId);
        if (payment == null) {
            throw new PaymentNotFoundException(paymentId);
        }

        return payment;
    }
}

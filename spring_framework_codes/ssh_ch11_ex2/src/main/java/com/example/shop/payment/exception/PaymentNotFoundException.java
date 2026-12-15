package com.example.shop.payment.exception;

public class PaymentNotFoundException extends RuntimeException {

    public PaymentNotFoundException(String paymentId) {
        super("Payment " + paymentId + " was not found. ");
    }
}

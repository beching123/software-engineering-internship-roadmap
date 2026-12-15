package com.example.shop.order.dto;

import java.math.BigDecimal;

public record PaymentResponse(String paymentId, String orderId, BigDecimal amount, String currency, String status) {
}

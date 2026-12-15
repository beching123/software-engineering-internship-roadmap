// PaymentResponse.java
package com.example.shop.payment.dto;

import java.math.BigDecimal;

public record PaymentResponse(String paymentId, String orderId, BigDecimal amount, String currency, String status) {
}

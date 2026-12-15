package com.example.shop.order.dto;

import java.math.BigDecimal;

public record PaymentRequest(String orderId, BigDecimal amount, String currency) {


}


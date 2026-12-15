// PaymentRequest.java
package com.example.shop.payment.dto;

import java.math.BigDecimal;

public record PaymentRequest (String orderId, BigDecimal amount, String currency){

}

package com.example.shop.order.service;

import com.example.shop.order.dto.PaymentRequest;
import com.example.shop.order.proxy.PaymentProxy;
import org.springframework.stereotype.Service;

import java.math.BigDecimal;

@Service
public class OrderPaymentService {

    private final PaymentProxy paymentProxy;

    public OrderPaymentService(PaymentProxy paymentProxy) {
        this.paymentProxy = paymentProxy;
    }

    public String pay(String orderId, BigDecimal total) {

        if (total == null || total.signum() <= 0) {
            throw new IllegalArgumentException("Total must be positive");
        }

        var response = paymentProxy.createPayment(new PaymentRequest(orderId, total, "XAF"));

        return response.status();
    }
}

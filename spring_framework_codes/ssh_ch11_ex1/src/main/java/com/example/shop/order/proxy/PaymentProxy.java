package com.example.shop.order.proxy;

import com.example.shop.order.dto.PaymentRequest;
import com.example.shop.order.dto.PaymentResponse;

public interface PaymentProxy {

    PaymentResponse createPayment(PaymentRequest request);

    PaymentResponse findPayment(String paymentId);

}

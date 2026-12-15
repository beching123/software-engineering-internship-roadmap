package com.example.shop.order.proxy;

import com.example.shop.order.dto.PaymentRequest;
import com.example.shop.order.dto.PaymentResponse;
import org.springframework.cloud.openfeign.FeignClient;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PathVariable;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestBody;

@FeignClient(name = "payment-service", url = "${client.payment.base-url}")
public interface PaymentFeignClient extends PaymentProxy {

    @Override
    @PostMapping("/payments")
    PaymentResponse createPayment(@RequestBody PaymentRequest request);

    @Override
    @GetMapping("/payments/{paymentId}")
    PaymentResponse findPayment(@PathVariable("paymentId") String paymentId);
}

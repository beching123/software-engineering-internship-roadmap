package com.example.shop.order.proxy;

import com.example.shop.order.dto.PaymentRequest;
import com.example.shop.order.dto.PaymentResponse;
import org.springframework.stereotype.Component;
import org.springframework.web.reactive.function.client.WebClient;
import reactor.core.publisher.Mono;

@Component
public class ReactivePaymentClient {

    private final WebClient client;

    public ReactivePaymentClient(WebClient paymentWebClient) {
        this.client = paymentWebClient;
    }

    public Mono<PaymentResponse> createPayment(PaymentRequest request) {
        return client.post()
                .uri("/payments")
                .bodyValue(request)
                .retrieve()
                .bodyToMono(PaymentResponse.class);

    }

    public Mono<PaymentResponse> findPayment(String id) {

        return client.get()
                .uri("/payments/{id}", id)
                .retrieve()
                .bodyToMono(PaymentResponse.class);
    }
}

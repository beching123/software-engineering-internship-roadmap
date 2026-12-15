package com.example.shop.order.config;

import org.springframework.beans.factory.annotation.Value;
import org.springframework.context.annotation.Bean;
import org.springframework.context.annotation.Configuration;
import org.springframework.web.reactive.function.client.WebClient;

@Configuration(proxyBeanMethods = false)
public class PaymentWebClientConfiguration {

    @Bean
    WebClient paymentWebClient(WebClient.Builder builder, @Value("${clients.payment.base-url}") String baseUrl) {
        return builder.baseUrl(baseUrl).build();
    }
}

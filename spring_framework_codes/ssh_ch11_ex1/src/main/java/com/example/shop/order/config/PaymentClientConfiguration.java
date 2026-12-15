package com.example.shop.order.config;

import org.springframework.beans.factory.annotation.Value;
import org.springframework.context.annotation.Bean;
import org.springframework.context.annotation.Configuration;
import org.springframework.web.client.RestClient;

@Configuration(proxyBeanMethods = false)
public class PaymentClientConfiguration {

    @Bean
    RestClient paymentRestClient(RestClient.Builder builder, @Value("${clients.payment.base-url}") String baseUrl) {
        return builder.baseUrl(baseUrl).build();
    }
}

package com.example.shop.order.proxy;

import com.example.shop.order.dto.PaymentRequest;
import com.example.shop.order.dto.PaymentResponse;
import org.springframework.http.MediaType;
import org.springframework.stereotype.Component;
import org.springframework.web.client.RestClient;
import org.springframework.web.client.RestClientException;
import org.springframework.web.client.RestClientResponseException;

@Component
public class RestClientPaymentProxy implements PaymentProxy {

    private final RestClient client;

    public RestClientPaymentProxy(RestClient paymentRestClient) {
        this.client = paymentRestClient;
    }

    @Override
    public PaymentResponse createPayment(PaymentRequest request) {

        try {
            return client.post().uri("/payments").contentType(MediaType.APPLICATION_JSON).accept(MediaType.APPLICATION_JSON).body(request).retrieve().body(PaymentResponse.class);
        } catch (RestClientResponseException ex) {
            throw new RemotePaymentException("Payment provider returned HTTP " + ex.getStatusCode(), ex);
        } catch (RestClientException ex) {

            throw new RemotePaymentException("Could not communicate with payment provider", ex);
        }
    }


    @Override
    public PaymentResponse findPayment(String paymentId) {
        try {
            return client.get().uri("/payments/{paymentId}", paymentId).accept(MediaType.APPLICATION_JSON).retrieve().body(PaymentResponse.class);
        } catch (RestClientException ex) {
            throw new RemotePaymentException("Could not retrieve payment", ex);
        }
    }
}

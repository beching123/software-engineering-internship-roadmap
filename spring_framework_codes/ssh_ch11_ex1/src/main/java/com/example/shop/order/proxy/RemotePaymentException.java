package com.example.shop.order.proxy;

public class RemotePaymentException extends  RuntimeException {

    public RemotePaymentException(String message, Throwable cause) {
        super(message, cause);
    }
}

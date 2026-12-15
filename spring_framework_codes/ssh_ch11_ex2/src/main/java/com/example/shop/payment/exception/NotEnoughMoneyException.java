// NotEnoughMoneyException.java
package com.example.shop.payment.exception;

public class NotEnoughMoneyException extends  RuntimeException {

    public NotEnoughMoneyException() {
        super("Not enough money to make the payment.");
    }
}

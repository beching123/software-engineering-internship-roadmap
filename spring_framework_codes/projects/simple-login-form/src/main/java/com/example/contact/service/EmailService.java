
package com.example.contact.service;

import com.example.contact.dto.ContactDTO;
import org.springframework.mail.javamail.JavaMailSender;
import org.springframework.stereotype.Service;
import org.springframework.mail.SimpleMailMessage;

@Service
public class EmailService {

    private final JavaMailSender email;

    public EmailService(JavaMailSender email) {
        this.email = email;
    }

    // Sending mail
    public void sendMail(ContactDTO contact) {

        SimpleMailMessage simpleMailMessage = new SimpleMailMessage();

        String senderEmail = "bechingrexzybate@gmail.com";
        String recipientEmail = "bechingrexzybate@gmail.com";

        String subject = "New Contact Form Submission";

        String messageBody = """
                New contact form submission:

                Name:    %s
                Email:   %s
                Phone:   %s

                Message:
                %s
                """.formatted(
                contact.uname(),
                contact.email(),
                contact.phone(),
                contact.message()
        );

        simpleMailMessage.setFrom(senderEmail);
        simpleMailMessage.setTo(recipientEmail);
        simpleMailMessage.setReplyTo(contact.email());
        simpleMailMessage.setSubject(subject);
        simpleMailMessage.setText(messageBody);

        email.send(simpleMailMessage);
    }
}

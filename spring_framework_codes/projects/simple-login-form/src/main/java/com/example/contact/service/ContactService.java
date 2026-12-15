
package com.example.contact.service;

import com.example.contact.dto.ContactDTO;
import com.example.contact.exception.ContactException;
import com.example.contact.model.Contact;
import com.example.contact.repository.ContactRepository;
import org.springframework.dao.DataAccessException;
import org.springframework.mail.MailException;
import org.springframework.stereotype.Service;

@Service
public class ContactService {

    private final ContactRepository repo;
    private final EmailService emailService;

    // Constructor injection
    public ContactService(ContactRepository repo, EmailService emailService) {
        this.repo = repo;
        this.emailService = emailService;
    }

    // Create contact from DTO
    public Contact createContact(ContactDTO contactDTO) {

        return new Contact(
                contactDTO.uname(),
                contactDTO.email(),
                contactDTO.phone(),
                contactDTO.message()
        );
    }

    // Save contact and send email
    public void submitContact(ContactDTO contactDTO) {

        Contact contact = createContact(contactDTO);

        // Save contact to database
        try {
            repo.create(contact);

        } catch (DataAccessException e) {
            throw new ContactException("Unable to save contact", e);
        }

        // Send notification email
        try {
            emailService.sendMail(contactDTO);

        } catch (MailException e) {
            System.err.println("Email sending failed: " + e.getMessage());
        }
    }
}

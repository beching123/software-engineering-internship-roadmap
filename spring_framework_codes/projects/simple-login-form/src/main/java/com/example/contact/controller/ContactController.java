package com.example.contact.controller;

import com.example.contact.dto.ContactDTO;
import com.example.contact.exception.ContactException;
import com.example.contact.service.ContactService;
import jakarta.validation.Valid;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.validation.BindingResult;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.ModelAttribute;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.servlet.mvc.support.RedirectAttributes;

@Controller
public class ContactController {

    private final ContactService contactService;

    // Constructor injection
    public ContactController(ContactService contactService) {
        this.contactService = contactService;
    }

    // Display contact form
    @GetMapping("/contacts")
    public String sendContactForm(Model model) {

        var contactForm = new ContactDTO("", "", "", "");
        model.addAttribute("contact", contactForm);

        return "contact";
    }

    // Receive and process form submission
    @PostMapping("/contacts")
    public String receiveContactForm(
            @Valid @ModelAttribute("contact") ContactDTO contactDTO,
            BindingResult bindingResult,
            Model model,
            RedirectAttributes redirectAttributes) {

        if (bindingResult.hasErrors()) {
            return "contact";
        }

        try {
            contactService.submitContact(contactDTO);

            redirectAttributes.addFlashAttribute(
                    "uname", contactDTO.uname()
            );

            return "redirect:/contacts/success";

        } catch (ContactException ex) {
            ex.printStackTrace();

            model.addAttribute("errorMessage",
                    "Sorry, we couldn't process your message. Please try again later.");

            return "contact";
        }
    }

    // Display success page
    @GetMapping("/contacts/success")
    public String redirectForm() {
        return "success";
    }
}

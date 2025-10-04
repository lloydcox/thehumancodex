<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Represents the email sent from the "Contact Us" form.
 *
 * This mailable class encapsulates the data submitted through the contact form
 * and builds the email using a markdown template.
 */
class ContactMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * The name of the person sending the message.
     *
     * @var string
     */
    public $name;

    /**
     * The email address of the person sending the message.
     *
     * @var string
     */
    public $email;

    /**
     * The content of the message.
     *
     * @var string
     */
    public $message;

    /**
     * Create a new message instance.
     *
     * @param string $name The sender's name.
     * @param string $email The sender's email address.
     * @param string $message The message content.
     */
    public function __construct(string $name, string $email, string $message)
    {
        $this->name = $name;
        $this->email = $email;
        $this->message = $message;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build(): self
    {
        return $this->subject('New Contact Form Submission')
                    ->markdown('mails.contactus');
    }
}

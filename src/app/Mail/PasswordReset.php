<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Represents the email sent to a user with a temporary password.
 *
 * This mailable is used in the "forgot password" process to deliver a
 * newly generated temporary password to the user.
 */
class PasswordReset extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * The URL to the login page.
     *
     * @var string
     */
    public $loginUrl;

    /**
     * The new temporary password for the user.
     *
     * @var string
     */
    public $newPassword;

    /**
     * Create a new message instance.
     *
     * @param string $newPassword The temporary password to be sent to the user.
     */
    public function __construct(string $newPassword)
    {
        $this->loginUrl = url('login');
        $this->newPassword = $newPassword;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build(): self
    {
        return $this->subject('Your Password Has Been Reset')
                    ->markdown('mails.reset');
    }
}

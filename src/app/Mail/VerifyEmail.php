<?php

namespace App\Mail;

use App\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Represents the email sent to a user for email address verification.
 *
 * This mailable class passes the user's email verification token to the view,
 * which will contain the link the user needs to click to verify their account.
 */
class VerifyEmail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * The user instance.
     *
     * @var \App\User
     */
    protected $user;

    /**
     * Create a new message instance.
     *
     * @param \App\User $user The user who needs to verify their email.
     */
    public function __construct(User $user)
    {
        $this->user = $user;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build(): self
    {
        return $this->subject('Verify Your Email Address')
                    ->view('email.verify')
                    ->with([
                        'email_token' => $this->user->email_token,
                    ]);
    }
}

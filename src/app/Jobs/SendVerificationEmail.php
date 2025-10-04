<?php

namespace App\Jobs;

use App\Mail\VerifyEmail;
use App\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

/**
 * A job to send a verification email to a user.
 *
 * This job is queued to handle the sending of verification emails
 * asynchronously, improving application performance and user experience.
 */
class SendVerificationEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The user instance.
     *
     * @var \App\User
     */
    protected $user;

    /**
     * Create a new job instance.
     *
     * @param \App\User $user The user to whom the verification email will be sent.
     */
    public function __construct(User $user)
    {
        $this->user = $user;
    }

    /**
     * Execute the job.
     *
     * This method constructs and sends the VerifyEmail mailable to the user.
     *
     * @return void
     */
    public function handle(): void
    {
        $email = new VerifyEmail($this->user);
        Mail::to($this->user->email)->send($email);
    }
}

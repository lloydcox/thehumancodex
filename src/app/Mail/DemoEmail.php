<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Represents a demonstration or placeholder email.
 *
 * This mailable class appears to be for testing or demonstration purposes.
 * It takes a generic 'demo' object but builds a static email.
 */
class DemoEmail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * A demonstration data object.
     *
     * @var mixed
     */
    public $demo;

    /**
     * Create a new message instance.
     *
     * @param mixed $demo A demonstration data object.
     */
    public function __construct($demo)
    {
        $this->demo = $demo;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build(): self
    {
        return $this->from('sender@example.com')
            ->subject('Demo Email')
            ->text('mails.demo');
    }
}

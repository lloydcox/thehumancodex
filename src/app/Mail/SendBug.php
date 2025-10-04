<?php

namespace App\Mail;

use App\BugReport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Represents the email sent to an administrator when a bug is reported.
 *
 * This mailable class carries the bug report details and up to three
 * image attachment filenames to be displayed in the email notification.
 */
class SendBug extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * The bug report instance.
     *
     * @var \App\BugReport
     */
    public $bug;

    /**
     * The filename of the first image attachment.
     *
     * @var string|null
     */
    public $image1;

    /**
     * The filename of the second image attachment.
     *
     * @var string|null
     */
    public $image2;

    /**
     * The filename of the third image attachment.
     *
     * @var string|null
     */
    public $image3;

    /**
     * Create a new message instance.
     *
     * @param \App\BugReport $bug The bug report model instance.
     * @param string|null $image_1 The filename for the first image.
     * @param string|null $image_2 The filename for the second image.
     * @param string|null $image_3 The filename for the third image.
     */
    public function __construct(BugReport $bug, ?string $image_1, ?string $image_2, ?string $image_3)
    {
        $this->bug = $bug;
        $this->image1 = $image_1;
        $this->image2 = $image_2;
        $this->image3 = $image_3;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build(): self
    {
        return $this->subject("Bug Reported: " . $this->bug->title)
                    ->markdown('mails.bug_report');
    }
}

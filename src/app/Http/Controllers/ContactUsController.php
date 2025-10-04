<?php

namespace App\Http\Controllers;

use App\Mail\ContactMail;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;

/**
 * Handles the "Contact Us" functionality.
 *
 * This controller is responsible for displaying the contact form and for
 * processing the form submission by sending an email to the administrator.
 */
class ContactUsController extends Controller
{
    /**
     * Display the contact us form.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function show(): View
    {
        return view('public.contact');
    }

    /**
     * Send the contact message to the administrator.
     *
     * Retrieves the name, email, and message from the request,
     * sends it using the ContactMail mailable, and redirects back
     * with a success message.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function sendMessage(): RedirectResponse
    {
        $name = request()->get('name');
        $email = request()->get('email');
        $message = request()->get('message');
        Mail::to(env('ADMIN_EMAIL'))->send(new ContactMail($name, $email, $message));
        return redirect()->back()->with('message', 'Message Sent Successfully !');
    }
}

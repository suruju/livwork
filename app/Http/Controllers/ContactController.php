<?php

namespace App\Http\Controllers;

use App\Http\Requests\Contact\StoreContactMessageRequest;
use App\Mail\ContactMessageMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function create(): View
    {
        return view('contact');
    }

    public function store(StoreContactMessageRequest $request): RedirectResponse
    {
        $data = $request->validated();

        Mail::to(config('livwork.contact.email'))->send(new ContactMessageMail(
            senderName: $data['name'],
            senderEmail: $data['email'],
            subjectLine: $data['subject'] ?? null,
            messageText: $data['message'],
        ));

        return redirect()
            ->route('contact')
            ->with('status', __('Thanks — your message has been sent. We will reply by email.'));
    }
}

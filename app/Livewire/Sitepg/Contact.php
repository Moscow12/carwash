<?php

namespace App\Livewire\Sitepg;

use App\Mail\ContactMessage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class Contact extends Component
{
    public $name = '';
    public $email = '';
    public $phone = '';
    public $subject = '';
    public $message = '';

    protected $rules = [
        'name' => 'required|string|min:3|max:150',
        'email' => 'required|string|email:rfc|max:200',
        'phone' => 'required|string|max:25',
        'subject' => 'required|string|min:5|max:150',
        'message' => 'required|string|min:10|max:5000',
    ];

    public function submit()
    {
        $details = $this->validate();

        // The form is public, so limit how many emails one visitor can trigger.
        $limitKey = 'contact-form:'.request()->ip();
        if (RateLimiter::tooManyAttempts($limitKey, 5)) {
            $this->addError('form', __('You have sent several messages already. Please try again in a few minutes.'));
            return;
        }
        RateLimiter::hit($limitKey, 600);

        // Sent right away rather than queued, so the visitor is only thanked once the mail server has taken it.
        try {
            Mail::to(config('mail.contact_address'))->send(new ContactMessage($details));
        } catch (TransportExceptionInterface $e) {
            report($e);
            $this->addError('form', __('We could not send your message right now. Please try again later or call us.'));
            return;
        }

        session()->flash('success', __('Thank you for your message! We will get back to you soon.'));

        $this->reset(['name', 'email', 'phone', 'subject', 'message']);
    }

    public function render()
    {
        return view('livewire.sitepg.contact')
            ->layout('components.layouts.sitepg', ['title' => __('Contact Us - BIMS')]);
    }
}

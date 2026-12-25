<?php

namespace Tests\Feature;

use App\Livewire\Sitepg\Contact;
use App\Mail\ContactMessage;
use Illuminate\Support\Facades\Mail;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    private function filledForm(): Testable
    {
        return Livewire::test(Contact::class)
            ->set('name', 'Asha Juma')
            ->set('email', 'asha@example.com')
            ->set('phone', '+255 700 000 000')
            ->set('subject', 'Hotel module')
            ->set('message', "Hello <b>team</b>,\nplease call me.");
    }

    public function test_a_message_is_emailed_to_the_company(): void
    {
        Mail::fake();

        $this->filledForm()->call('submit')->assertHasNoErrors()->assertSet('message', '')->assertSee('Thank you for your message!');

        Mail::assertSent(ContactMessage::class, function (ContactMessage $mail) {
            $mail->assertSeeInHtml('+255 700 000 000');
            $mail->assertSeeInHtml('Hello &lt;b&gt;team&lt;/b&gt;,<br', false);

            return $mail->hasTo('info@techscales.co.tz')
                && $mail->hasReplyTo('asha@example.com')
                && $mail->hasSubject('Website message: Hotel module');
        });
    }

    public function test_incomplete_messages_are_not_sent(): void
    {
        Mail::fake();

        Livewire::test(Contact::class)->call('submit')->assertHasErrors(['name', 'email', 'phone', 'subject', 'message']);

        Mail::assertNothingSent();
    }

    public function test_a_mail_failure_keeps_the_text_and_does_not_thank_the_visitor(): void
    {
        Mail::shouldReceive('to->send')->andThrow(new TransportException('down'));

        $this->filledForm()->call('submit')
            ->assertHasErrors('form')
            ->assertSet('subject', 'Hotel module')
            ->assertDontSee('Thank you for your message!');
    }

    public function test_one_visitor_cannot_flood_the_inbox(): void
    {
        Mail::fake();

        foreach (range(1, 5) as $i) {
            $this->filledForm()->call('submit')->assertHasNoErrors();
        }
        $this->filledForm()->call('submit')->assertHasErrors('form');

        Mail::assertSentCount(5);
    }
}

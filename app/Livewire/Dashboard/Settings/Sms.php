<?php

namespace App\Livewire\Dashboard\Settings;

use App\Models\AdminSmsSetting;
use App\Rules\KnownPlaceholders;
use App\Services\Sms\AdminSmsNotifier;
use App\Services\Sms\SmsManager;
use App\Services\Sms\SmsText;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;

/** The SMS tab of the admin settings: the admin's SMS account, phone number and alert messages. */
class Sms extends Component
{
    public bool $enabled = false;

    public string $provider = '';

    /** Only ever holds a newly typed key; the saved one is not sent to the browser. */
    public string $api_key = '';

    public string $sender_id = '';

    public string $phone = '';

    public bool $notify_registration = true;

    public string $registration_template = '';

    public bool $notify_expiry = true;

    public string $expiry_template = '';

    public function boot(): void
    {
        abort_unless(Auth::user()?->role === 'admin', 403);
    }

    public function mount(): void
    {
        $settings = AdminSmsSetting::current();

        $this->enabled = $settings->enabled;
        $this->provider = $settings->provider ?? '';
        $this->sender_id = $settings->sender_id ?? '';
        $this->phone = $settings->phone ?? '';
        $this->notify_registration = $settings->notify_registration;
        $this->registration_template = $settings->registration_template ?: AdminSmsNotifier::DEFAULT_REGISTRATION_TEMPLATE;
        $this->notify_expiry = $settings->notify_expiry;
        $this->expiry_template = $settings->expiry_template ?: AdminSmsNotifier::DEFAULT_EXPIRY_TEMPLATE;
    }

    public function save(): void
    {
        $settings = AdminSmsSetting::current();
        // A key belongs to its provider, so it is not kept for another one
        $savedKey = $settings->provider === $this->provider ? $settings->api_key : null;
        $required = $this->enabled ? 'required' : 'nullable';

        $this->phone = trim($this->phone);
        $this->validate([
            'provider' => [$required, Rule::in(array_keys(SmsManager::providers()))],
            'sender_id' => [$required, 'string', 'max:255'],
            'api_key' => [$savedKey ? 'nullable' : $required, 'string'],
            'phone' => [$required, 'string', 'max:20', 'regex:/^\+?[0-9][0-9 ]{7,}$/'],
            'registration_template' => ['nullable', 'string', 'max:480', new KnownPlaceholders(AdminSmsNotifier::REGISTRATION_PLACEHOLDERS)],
            'expiry_template' => ['nullable', 'string', 'max:480', new KnownPlaceholders(AdminSmsNotifier::EXPIRY_PLACEHOLDERS)],
        ], [
            'provider.required' => __('Choose an SMS provider.'),
            'provider.in' => __('Choose an SMS provider from the list.'),
            'sender_id.required' => __('Enter the sender ID approved by your SMS provider.'),
            'api_key.required' => __('Enter the API key for this SMS provider.'),
            'phone.required' => __('Enter the phone number that should receive the alerts.'),
            'phone.regex' => __('Enter a valid phone number, such as 0712345678.'),
        ]);

        $settings->update([
            'enabled' => $this->enabled,
            'provider' => $this->provider ?: null,
            'api_key' => trim($this->api_key) ?: $savedKey,
            'sender_id' => trim($this->sender_id) ?: null,
            'phone' => $this->phone ?: null,
            'notify_registration' => $this->notify_registration,
            'registration_template' => trim($this->registration_template) ?: null,
            'notify_expiry' => $this->notify_expiry,
            'expiry_template' => trim($this->expiry_template) ?: null,
        ]);

        $this->api_key = '';
        $this->mount();
        session()->flash('sms-success', __('SMS settings saved successfully.'));
    }

    /** Send a real SMS to the saved phone number using the saved settings. */
    public function sendTest(AdminSmsNotifier $notifier): void
    {
        $settings = AdminSmsSetting::current();

        if (! $settings->isReady()) {
            session()->flash('sms-error', __('Switch SMS on and save complete settings first.'));
        } elseif ($notifier->deliver('Test SMS from '.config('app.name').' at '.now()->format('H:i:s'))) {
            session()->flash('sms-success', __('Test SMS sent to :test_sms_phone.', ['test_sms_phone' => $settings->phone]));
        } else {
            session()->flash('sms-error', $settings->fresh()->last_sms_error);
        }
    }

    public function restoreText(string $message): void
    {
        match ($message) {
            'registration' => $this->registration_template = AdminSmsNotifier::DEFAULT_REGISTRATION_TEMPLATE,
            'expiry' => $this->expiry_template = AdminSmsNotifier::DEFAULT_EXPIRY_TEMPLATE,
            default => null,
        };
        $this->resetValidation("{$message}_template");
    }

    public function render()
    {
        $settings = AdminSmsSetting::current();
        $example = [
            'name' => 'Asha Juma',
            'owner' => 'Asha Juma',
            'phone' => '0712345678',
            'email' => 'asha@example.com',
            'business' => 'Mlimani Shop',
            'type' => 'pos',
            'plan' => 'Standard',
            'date' => now()->format('j M Y'),
        ];
        $preview = function (string $text) use ($example) {
            $text = AdminSmsNotifier::fill($text, $example);

            return ['text' => $text, 'parts' => SmsText::parts($text)];
        };

        return view('livewire.dashboard.settings.sms', [
            'settings' => $settings,
            'providers' => SmsManager::providers(),
            'keySaved' => $settings->api_key && $settings->provider === $this->provider,
            // The check runs daily, so two quiet days mean the scheduler is not working
            'checkIsLate' => ! $settings->expiry_checked_at || $settings->expiry_checked_at->lt(now()->subDays(2)),
            'messages' => [
                'registration' => [
                    'icon' => 'ti-user-plus',
                    'title' => __('New user registered'),
                    'help' => __('Sent when someone creates an account on the website.'),
                    'on' => $this->notify_registration,
                    'placeholders' => AdminSmsNotifier::REGISTRATION_PLACEHOLDERS,
                    'preview' => $preview($this->registration_template),
                ],
                'expiry' => [
                    'icon' => 'ti-calendar-x',
                    'title' => __('License expired'),
                    'help' => __('Sent once for each business, at the first 09:00 check after its license expires.'),
                    'on' => $this->notify_expiry,
                    'placeholders' => AdminSmsNotifier::EXPIRY_PLACEHOLDERS,
                    'preview' => $preview($this->expiry_template),
                ],
            ],
        ]);
    }
}

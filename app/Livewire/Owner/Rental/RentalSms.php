<?php

namespace App\Livewire\Owner\Rental;

use App\Console\Commands\SendRentalReminders;
use App\Models\Business;
use App\Models\CarwashSetting;
use App\Models\CommunicationLog;
use App\Rules\KnownPlaceholders;
use App\Services\Sms\RentalSmsNotifier;
use App\Services\Sms\SmsManager;
use App\Services\Sms\SmsText;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/** Window where the owner chooses which SMS tenants get, and sees what was sent. */
class RentalSms extends Component
{
    #[Locked]
    public ?string $businessId = null;

    public string $tab = 'messages';

    public string $language = 'en';

    public $days_before = RentalSmsNotifier::DEFAULT_DAYS_BEFORE;

    public array $enabled = [];

    public array $texts = [];

    #[On('open-rental-sms')]
    public function open(string $business): void
    {
        $this->authorize('manage_rent_payments');
        abort_unless(Business::where('owner_id', Auth::id())->where('type', 'rental')->whereKey($business)->exists(), 403);

        $this->reset();
        $this->resetValidation();
        $this->businessId = $business;

        $options = RentalSmsNotifier::options(CarwashSetting::getForBusiness($business), app()->getLocale());
        $this->language = $options['language'];
        $this->days_before = $options['days_before'];
        $this->enabled = $options['on'];
        $this->texts = $options['texts'];
    }

    public function close(): void
    {
        $this->businessId = null;
    }

    /** Another language replaces the standard texts, but never one the owner wrote. */
    public function updatedLanguage(): void
    {
        if (! array_key_exists($this->language, RentalSmsNotifier::DEFAULT_TEXTS)) {
            $this->language = 'en';
        }

        foreach (RentalSmsNotifier::MESSAGES as $message) {
            if (in_array($this->texts[$message] ?? '', ['', ...array_column(RentalSmsNotifier::DEFAULT_TEXTS, $message)], true)) {
                $this->texts[$message] = RentalSmsNotifier::DEFAULT_TEXTS[$this->language][$message];
            }
        }
    }

    public function restoreText(string $message): void
    {
        if (in_array($message, RentalSmsNotifier::MESSAGES, true)) {
            $this->texts[$message] = RentalSmsNotifier::DEFAULT_TEXTS[$this->language][$message];
            $this->resetValidation("texts.{$message}");
        }
    }

    public function save(): void
    {
        $this->authorize('manage_rent_payments');

        if (! $this->businessId) {
            return;
        }

        $rules = [
            'language' => ['required', Rule::in(array_keys(RentalSmsNotifier::DEFAULT_TEXTS))],
            'days_before' => ['required', 'integer', 'min:1', 'max:90'],
        ];
        foreach (RentalSmsNotifier::MESSAGES as $message) {
            $rules["enabled.{$message}"] = ['boolean'];
            $rules["texts.{$message}"] = ['required', 'string', 'max:480', new KnownPlaceholders(RentalSmsNotifier::PLACEHOLDERS[$message])];
        }
        $this->validate($rules, [], ['days_before' => __('days before'), 'texts.*' => __('message')]);

        CarwashSetting::getForBusiness($this->businessId)->update(['rental_sms' => [
            'language' => $this->language,
            'days_before' => (int) $this->days_before,
            'on' => array_map('boolval', array_intersect_key($this->enabled, array_flip(RentalSmsNotifier::MESSAGES))),
            'texts' => array_map('trim', array_intersect_key($this->texts, array_flip(RentalSmsNotifier::MESSAGES))),
        ]]);

        session()->flash('rental-sms-saved', __('Saved.'));
    }

    public function render()
    {
        if (! $this->businessId) {
            return view('livewire.owner.rental.rental-sms');
        }

        $settings = CarwashSetting::getForBusiness($this->businessId);
        $example = [
            'customer' => 'Asha Juma',
            'business' => $settings->business_name ?: Business::whereKey($this->businessId)->value('name'),
            'property' => 'Mlimani View',
            'unit' => 'A-12',
            'rent' => 250000,
            'deposit' => 250000,
            'amount' => 200000,
            'balance' => 50000,
            'month' => now()->startOfMonth(),
            'start' => now(),
            'end' => now()->addYear()->subDay(),
            'days' => (string) (int) $this->days_before,
        ];
        $lastRun = Cache::get(SendRentalReminders::LAST_RUN);

        return view('livewire.owner.rental.rental-sms', [
            'ready' => SmsManager::isReady($settings),
            'previews' => collect(RentalSmsNotifier::MESSAGES)->mapWithKeys(function ($message) use ($settings, $example) {
                $end = match ($message) {
                    'ending' => ['end' => now()->addDays((int) $this->days_before)],
                    'ended' => ['end' => now()->subDay()],
                    default => [],
                };
                $text = RentalSmsNotifier::fill((string) ($this->texts[$message] ?? ''), $settings, $this->language, $end + $example);

                return [$message => ['text' => $text, 'parts' => SmsText::parts($text)]];
            }),
            // The scheduler runs daily, so two quiet days mean it is not working
            'checkedAt' => $lastRun ? now()->parse($lastRun) : null,
            'checkIsLate' => ! $lastRun || now()->parse($lastRun)->lt(now()->subDays(2)),
            'sent' => $this->tab === 'sent'
                ? CommunicationLog::where('business_id', $this->businessId)->where('template', 'like', 'rental%')->with('customer:id,name')->latest()->limit(30)->get()
                : collect(),
        ]);
    }
}

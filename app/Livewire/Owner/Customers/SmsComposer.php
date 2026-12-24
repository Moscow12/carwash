<?php

namespace App\Livewire\Owner\Customers;

use App\Models\CarwashSetting;
use App\Models\CommunicationLog;
use App\Models\customers;
use App\Rules\KnownPlaceholders;
use App\Services\Sms\SmsDelivery;
use App\Services\Sms\SmsManager;
use App\Services\Sms\SmsText;
use App\Traits\HasBusinessAccess;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Writes one SMS to one or many customers.
 *
 * Sending happens in short batches that the browser asks for one after another. This shows live
 * progress, needs no queue worker and never runs into a request time limit.
 */
class SmsComposer extends Component
{
    use HasBusinessAccess;

    public const PLACEHOLDERS = ['customer', 'business', 'balance'];

    public const PRESETS = [
        'custom' => ['label' => 'Write my own', 'icon' => 'ti-pencil', 'text' => ''],
        'debt' => ['label' => 'Debt reminder', 'icon' => 'ti-cash', 'text' => 'Dear {customer}, this is a reminder that your balance at {business} is {balance}. Please pay at your earliest convenience. Thank you.'],
        'thanks' => ['label' => 'Thank you', 'icon' => 'ti-heart', 'text' => 'Dear {customer}, thank you for choosing {business}. We look forward to seeing you again.'],
        'offer' => ['label' => 'Offer', 'icon' => 'ti-discount-2', 'text' => 'Dear {customer}, we have a special offer for you at {business}. Visit us today!'],
    ];

    /** A batch ends after this many messages or seconds, whichever comes first. */
    private const BATCH_SIZE = 5;

    private const BATCH_SECONDS = 8;

    /** Repeated failures usually mean no credit or a wrong key, so the rest would fail too. */
    private const STOP_AFTER_FAILURES = 5;

    /** closed, compose, sending or done */
    #[Locked]
    public string $step = 'closed';

    /** @var array<int, string> */
    #[Locked]
    public array $customerIds = [];

    /** @var array<int, string> */
    #[Locked]
    public array $logIds = [];

    #[Locked]
    public int $position = 0;

    #[Locked]
    public int $failuresInARow = 0;

    public string $preset = 'custom';

    public string $message = '';

    #[On('compose-sms')]
    public function compose(array $ids, string $preset = 'custom'): void
    {
        $this->authorize('send_customer_sms');

        if ($this->step === 'sending') {
            return;
        }

        $this->reset();
        $this->resetValidation();
        $this->customerIds = array_values(array_unique(array_filter($ids, 'is_string')));
        $this->usePreset($preset);
        $this->step = 'compose';
    }

    public function usePreset(string $preset): void
    {
        $this->preset = array_key_exists($preset, self::PRESETS) ? $preset : 'custom';
        $text = self::PRESETS[$this->preset]['text'];
        $this->message = $text === '' ? '' : __($text);
        $this->resetValidation();
    }

    public function close(): void
    {
        if ($this->step !== 'sending') {
            $this->reset();
        }
    }

    /**
     * Who will get the message, and who is left out and why.
     *
     * @return array{recipients: Collection<int, customers>, settings: Collection<string, CarwashSetting>, skipped: array<string, int>}
     */
    private function plan(): array
    {
        $customers = customers::whereIn('business_id', $this->getAccessibleBusinessIds())
            ->whereIn('id', $this->customerIds)
            ->withDebt()
            ->with('business:id,name')
            ->orderBy('name')
            ->get();

        $settings = CarwashSetting::whereIn('business_id', $customers->pluck('business_id')->unique())->get()->keyBy('business_id');
        $aboutDebt = str_contains($this->message, '{balance}');

        $groups = $customers->groupBy(fn ($customer) => match (true) {
            trim((string) $customer->phone) === '' => 'no phone number',
            ! SmsManager::isReady($settings->get($customer->business_id)) => 'SMS is not set up for their business',
            $aboutDebt && $customer->debt <= 0 => 'no debt, and the message mentions a balance',
            default => 'send',
        });

        return [
            'recipients' => $groups->pull('send', collect()),
            'settings' => $settings,
            'skipped' => $groups->map->count()->all(),
        ];
    }

    private function textFor(customers $customer, CarwashSetting $settings): string
    {
        return strtr(trim($this->message), [
            '{customer}' => $customer->name,
            '{business}' => $settings->business_name ?: $customer->business?->name,
            '{balance}' => $settings->money((float) $customer->debt),
        ]);
    }

    public function send(): void
    {
        $this->authorize('send_customer_sms');

        if ($this->step !== 'compose') {
            return;
        }

        $this->validate(
            ['message' => ['required', 'string', 'max:480', new KnownPlaceholders(self::PLACEHOLDERS)]],
            ['message.required' => __('Write a message first.')],
        );

        $plan = $this->plan();

        if ($plan['recipients']->isEmpty()) {
            $this->addError('message', __('None of the chosen customers can receive this message.'));

            return;
        }

        $this->logIds = DB::transaction(fn () => $plan['recipients']->map(fn ($customer) => CommunicationLog::create([
            'business_id' => $customer->business_id,
            'customer_id' => $customer->id,
            'channel' => 'sms',
            'recipient' => trim($customer->phone),
            'body' => $this->textFor($customer, $plan['settings'][$customer->business_id]),
            'status' => 'pending',
        ])->id)->values()->all());

        $this->position = 0;
        $this->failuresInARow = 0;
        $this->step = 'sending';
    }

    /**
     * Send the next few messages. The browser keeps calling this until it returns false.
     */
    public function sendNextBatch(SmsDelivery $delivery): bool
    {
        $this->authorize('send_customer_sms');

        if ($this->step !== 'sending') {
            return false;
        }

        $startedAt = microtime(true);
        $batch = array_slice($this->logIds, $this->position, self::BATCH_SIZE);
        $logs = CommunicationLog::whereIn('id', $batch)->get()->keyBy('id');

        foreach ($batch as $id) {
            $sent = $logs->has($id) && $delivery->deliver($logs[$id]);
            $this->position++;
            $this->failuresInARow = $sent ? 0 : $this->failuresInARow + 1;

            if ($this->failuresInARow >= self::STOP_AFTER_FAILURES) {
                $this->cancelRemaining('Not sent: stopped after several failures in a row.');

                break;
            }

            if (microtime(true) - $startedAt > self::BATCH_SECONDS) {
                break;
            }
        }

        if ($this->position >= count($this->logIds)) {
            $this->step = 'done';
            $this->dispatch('sms-finished');
        }

        return $this->step === 'sending';
    }

    public function stop(): void
    {
        if ($this->step === 'sending') {
            $this->cancelRemaining('Not sent: stopped by user.');
            $this->step = 'done';
        }
    }

    private function cancelRemaining(string $reason): void
    {
        CommunicationLog::whereIn('id', array_slice($this->logIds, $this->position))
            ->where('status', 'pending')
            ->update(['status' => 'failed', 'error_message' => $reason]);

        $this->position = count($this->logIds);
    }

    public function render()
    {
        $data = ['step' => $this->step];

        if ($this->step === 'compose') {
            $plan = $this->plan();
            $first = $plan['recipients']->first();
            $written = trim($this->message) !== '';

            $data += $plan + [
                'chosen' => count($this->customerIds),
                'previewFor' => $first,
                'preview' => $first && $written ? $this->textFor($first, $plan['settings'][$first->business_id]) : null,
                'smsCount' => $written ? $plan['recipients']->sum(fn ($customer) => SmsText::parts($this->textFor($customer, $plan['settings'][$customer->business_id]))) : 0,
            ];
        } elseif ($this->step !== 'closed') {
            $logs = CommunicationLog::whereIn('id', $this->logIds);

            $data += [
                'total' => count($this->logIds),
                'sentCount' => (clone $logs)->where('status', 'sent')->count(),
                'failures' => $this->step === 'done' ? (clone $logs)->where('status', 'failed')->with('customer:id,name')->get() : collect(),
            ];
        }

        return view('livewire.owner.customers.sms-composer', $data);
    }
}

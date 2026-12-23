<?php

namespace App\Services\Sms;

use App\Jobs\DeliverSms;
use App\Models\CarwashSetting;
use App\Models\CommunicationLog;
use App\Models\RentPayment;
use App\Models\TenancyAgreement;
use Carbon\CarbonInterface;

/**
 * Texts tenants about their contract and rent, following the business's choices.
 * Call it after the database commit. It never throws: a failed SMS must not fail the rental work.
 *
 * Every SMS is logged under a key for its contract and date, so the same message is never sent twice.
 */
class RentalSmsNotifier
{
    /** The messages, in the order they happen. */
    public const MESSAGES = ['start', 'payment', 'ending', 'ended'];

    public const PLACEHOLDERS = [
        'start' => ['customer', 'business', 'property', 'unit', 'rent', 'deposit', 'start', 'end'],
        'payment' => ['customer', 'business', 'property', 'unit', 'amount', 'month', 'balance', 'start', 'end'],
        'ending' => ['customer', 'business', 'property', 'unit', 'rent', 'start', 'end', 'days'],
        'ended' => ['customer', 'business', 'property', 'unit', 'start', 'end'],
    ];

    /** The tenant's language can differ from the owner's, so both are always available. */
    public const DEFAULT_TEXTS = [
        'en' => [
            'start' => 'Dear {customer}, welcome to {property}, unit {unit}. Contract start: {start}. Contract end: {end}. Rent per month: {rent}. {business}',
            'payment' => 'Dear {customer}, {business} has received your rent of {amount} for {month}, {property} unit {unit}. Balance for the month: {balance}. Thank you.',
            'ending' => 'Dear {customer}, your contract for {property}, unit {unit} ends on {end}. Days left: {days}. Please contact {business} to renew.',
            'ended' => 'Dear {customer}, your contract for {property}, unit {unit} ended on {end}. Please contact {business} to renew or hand over the unit. Thank you.',
        ],
        'sw' => [
            'start' => 'Ndugu {customer}, karibu {property}, uniti {unit}. Mkataba unaanza: {start}. Unaisha: {end}. Kodi kwa mwezi: {rent}. {business}',
            'payment' => 'Ndugu {customer}, {business} imepokea kodi yako {amount} ya {month}, {property} uniti {unit}. Salio la mwezi: {balance}. Asante.',
            'ending' => 'Ndugu {customer}, mkataba wako wa {property}, uniti {unit} unaisha {end}. Siku zilizobaki: {days}. Wasiliana na {business} kuhuisha.',
            'ended' => 'Ndugu {customer}, mkataba wako wa {property}, uniti {unit} uliisha {end}. Wasiliana na {business} kuhuisha au kukabidhi uniti. Asante.',
        ],
    ];

    private const NO_END_DATE = ['en' => 'no end date', 'sw' => 'hakuna tarehe ya mwisho'];

    public const DEFAULT_DAYS_BEFORE = 30;

    /** A contract that ended longer ago than this gets no message, so switching it on doesn't text old tenants. */
    private const ENDED_WITHIN_DAYS = 7;

    private const MAX_ATTEMPTS = 3;

    /**
     * The saved choices, completed with defaults. Everything is off until the owner switches it on.
     *
     * @return array{language: string, days_before: int, on: array<string, bool>, texts: array<string, string>}
     */
    public static function options(CarwashSetting $settings, string $defaultLanguage = 'en'): array
    {
        $saved = $settings->rental_sms ?? [];
        $language = array_key_exists($saved['language'] ?? '', self::DEFAULT_TEXTS) ? $saved['language'] : $defaultLanguage;

        return [
            'language' => $language,
            'days_before' => (int) ($saved['days_before'] ?? self::DEFAULT_DAYS_BEFORE),
            'on' => array_map('boolval', array_replace(array_fill_keys(self::MESSAGES, false), $saved['on'] ?? [])),
            'texts' => array_replace(self::DEFAULT_TEXTS[$language], array_filter($saved['texts'] ?? [])),
        ];
    }

    /**
     * Call when an agreement was created or its status changed. $previousStatus is null for a new one.
     */
    public function statusChanged(TenancyAgreement $agreement, ?string $previousStatus): void
    {
        rescue(function () use ($agreement, $previousStatus) {
            $status = $agreement->agreement_status;
            $today = $this->today($this->settings($agreement));

            if ($status === $previousStatus) {
                return;
            }

            if ($status === 'active' && ! ($agreement->end_date && $agreement->end_date->toDateString() < $today->toDateString())) {
                $this->send('start', $agreement, $agreement->start_date);
            } elseif ($previousStatus === 'active' && in_array($status, ['terminated', 'expired'], true)) {
                // A contract stopped early ends today, whatever its original end date
                $this->send('ended', $agreement, $agreement->end_date?->toDateString() < $today->toDateString() ? $agreement->end_date : $today);
            }
        });
    }

    /**
     * Confirm a rent payment, because the user chose SMS as its receipt.
     *
     * @return ?string why nothing was sent, as a translation key, or null when it is on its way
     */
    public function paymentReceived(RentPayment $payment): ?string
    {
        return rescue(function () use ($payment) {
            $agreement = $payment->agreement;
            $month = $payment->payment_for_month->copy()->startOfMonth();
            $paid = (float) $agreement->rentPayments()->whereDate('payment_for_month', $month->toDateString())->sum('amount_paid');

            return $this->send('payment', $agreement, null, [
                'amount' => (float) $payment->amount_paid,
                'month' => $month,
                'balance' => max(0, $agreement->periodChargeForMonth($month) - $paid),
            ], $payment->id);
        }, 'The SMS could not be prepared.');
    }

    /** The daily check for contracts that end soon or have just ended. Returns how many SMS were tried. */
    public function sendContractReminders(CarwashSetting $settings): int
    {
        $options = self::options($settings);

        if (! SmsManager::isReady($settings) || (! $options['on']['ending'] && ! $options['on']['ended'])) {
            return 0;
        }

        $today = $this->today($settings);
        $count = 0;

        $agreements = TenancyAgreement::where('agreement_status', 'active')
            ->whereHas('landlord', fn ($query) => $query->where('business_id', $settings->business_id))
            ->whereDate('end_date', '>=', $today->copy()->subDays(self::ENDED_WITHIN_DAYS)->toDateString())
            ->whereDate('end_date', '<=', $today->copy()->addDays($options['days_before'])->toDateString())
            ->get();

        foreach ($agreements as $agreement) {
            // The contract still runs on its last day
            $message = $agreement->end_date->toDateString() < $today->toDateString() ? 'ended' : 'ending';

            if (rescue(fn () => $this->send($message, $agreement, $agreement->end_date, now: true), 'failed') === null) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * @param  ?CarbonInterface  $date  the contract date this message is about
     * @param  array<string, mixed>  $extra
     */
    private function send(string $message, TenancyAgreement $agreement, ?CarbonInterface $date, array $extra = [], ?string $paymentId = null, bool $now = false): ?string
    {
        $settings = $this->settings($agreement);
        $options = self::options($settings, $agreement->landlord->business?->owner?->preferredLanguage() ?? 'en');

        // A payment SMS is chosen on the payment form; the others follow the switches
        if ($message !== 'payment' && ! $options['on'][$message]) {
            return 'This message is switched off.';
        }

        if (! SmsManager::isReady($settings)) {
            return 'SMS is not set up for this business.';
        }

        $customer = $agreement->customer;
        $phone = trim((string) $customer?->phone);

        if ($phone === '' || $customer->business_id !== $settings->business_id) {
            return 'The tenant has no phone number.';
        }

        $key = 'rental_'.$message.':'.($paymentId ?? $agreement->id.':'.$date?->toDateString());

        if (! $this->maySend($settings->business_id, $key)) {
            return 'This message was already sent.';
        }

        $end = in_array($message, ['ending', 'ended'], true) ? $date : $agreement->end_date;
        $text = self::fill($options['texts'][$message], $settings, $options['language'], [
            'customer' => $customer->name,
            'business' => $settings->business_name ?: $agreement->landlord->business?->name,
            'property' => $agreement->unit?->property?->property_name,
            'unit' => $agreement->unit?->unit_number,
            'rent' => (float) $agreement->rent_amount,
            'deposit' => (float) $agreement->deposit_paid,
            'start' => $agreement->start_date,
            'end' => $end,
            'days' => $end ? (string) max(0, (int) $this->today($settings)->diffInDays($end->copy()->startOfDay(), false)) : '',
        ] + $extra);

        // Logged before it is sent, so a second click already finds it
        $log = CommunicationLog::create([
            'business_id' => $settings->business_id,
            'customer_id' => $customer->id,
            'channel' => 'sms',
            'template' => $key,
            'recipient' => $phone,
            'body' => $text,
            'status' => 'pending',
        ]);
        $now ? DeliverSms::dispatchSync($log->id) : DeliverSms::dispatchAfterResponse($log->id);

        return null;
    }

    /** @param  array<string, mixed>  $values  dates and amounts are written in the message's language and the business's currency */
    public static function fill(string $text, CarwashSetting $settings, string $language, array $values): string
    {
        $replace = [];
        foreach ($values as $name => $value) {
            $replace['{'.$name.'}'] = match (true) {
                $value instanceof CarbonInterface => $value->copy()->locale($language)->translatedFormat($name === 'month' ? 'F Y' : 'j M Y'),
                is_float($value) || is_int($value) => $settings->money((float) $value),
                $name === 'end' && $value === null => self::NO_END_DATE[$language],
                default => (string) $value,
            };
        }

        return strtr($text, $replace);
    }

    /** Not again after it was sent, or may have been. A clear failure, such as no credit, is retried a few times. */
    private function maySend(string $businessId, string $key): bool
    {
        $earlier = CommunicationLog::where('business_id', $businessId)->where('template', $key)->get(['status', 'error_message']);

        return $earlier->count() < self::MAX_ATTEMPTS
            && $earlier->every(fn ($log) => $log->status === 'failed' && $log->error_message !== SmsDelivery::INTERRUPTED);
    }

    private function settings(TenancyAgreement $agreement): CarwashSetting
    {
        return CarwashSetting::getForBusiness($agreement->landlord->business_id);
    }

    /** Today's date where the business is, comparable with the dates stored on agreements. */
    private function today(CarwashSetting $settings): CarbonInterface
    {
        return now()->parse(now($settings->timezone ?: null)->toDateString());
    }
}

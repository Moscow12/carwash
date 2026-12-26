<?php

namespace App\Services\Sms;

use App\Jobs\SendAdminSms;
use App\Models\AdminSmsSetting;
use App\Models\Business;
use App\Models\BusinessSubscription;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/** Texts the platform admin about new registrations and expired licenses, following Admin > Settings > SMS. */
class AdminSmsNotifier
{
    public const DEFAULT_REGISTRATION_TEMPLATE = 'New registration on BIMS: {name}, phone {phone}, business: {business} ({type}). {date}';

    public const DEFAULT_EXPIRY_TEMPLATE = 'BIMS license expired: {business}, owner {owner}, phone {phone}. Plan: {plan}. Expired on {date}.';

    public const REGISTRATION_PLACEHOLDERS = ['name', 'phone', 'email', 'business', 'type', 'date'];

    public const EXPIRY_PLACEHOLDERS = ['business', 'owner', 'phone', 'plan', 'date'];

    /** Anyone can register, so a flood of sign-ups must not use up the SMS credit. */
    private const MAX_REGISTRATION_SMS_PER_HOUR = 30;

    /** Licenses that expired longer ago get no SMS, so switching alerts on doesn't report old ones. */
    private const EXPIRED_WITHIN_DAYS = 7;

    /** Call it after the database commit. It never throws: a failed SMS must not fail a registration. */
    public function userRegistered(User $user, ?Business $business = null): void
    {
        rescue(function () use ($user, $business) {
            $settings = AdminSmsSetting::current();

            if (! $settings->isReady() || ! $settings->notify_registration) {
                return;
            }

            $allowed = RateLimiter::attempt('admin-registration-sms', self::MAX_REGISTRATION_SMS_PER_HOUR, fn () => true, 3600);
            if (! $allowed) {
                Log::warning('Admin registration SMS skipped: hourly limit reached.', ['user_id' => $user->id]);

                return;
            }

            SendAdminSms::dispatchAfterResponse(self::fill($settings->registration_template ?: self::DEFAULT_REGISTRATION_TEMPLATE, [
                'name' => $user->name,
                'phone' => $user->phone,
                'email' => $user->email,
                'business' => $business?->name,
                'type' => $business?->type,
                'date' => now()->format('j M Y'),
            ]));
        });
    }

    /** The daily check. Each expiry is reported once; a failed SMS is tried again the next day. Returns how many were sent. */
    public function sendExpiredLicenses(): int
    {
        $settings = AdminSmsSetting::current();
        $settings->update(['expiry_checked_at' => now()]);

        if (! $settings->isReady() || ! $settings->notify_expiry) {
            return 0;
        }

        // "active" too: a license that lapsed today may not have been marked as expired yet
        $subscriptions = BusinessSubscription::with(['business.owner', 'plan'])
            ->whereIn('status', ['active', 'expired'])
            ->whereBetween('expires_at', [now()->subDays(self::EXPIRED_WITHIN_DAYS), now()])
            ->where(fn ($query) => $query->whereNull('expiry_notified_at')->orWhereColumn('expiry_notified_at', '<', 'expires_at'))
            ->orderBy('expires_at')
            ->get();

        $count = 0;
        foreach ($subscriptions as $subscription) {
            $business = $subscription->business;
            $previous = $subscription->expiry_notified_at;

            // Marked first, so an interrupted run does not send it twice
            $subscription->update(['expiry_notified_at' => now()]);

            $sent = $this->deliver(self::fill($settings->expiry_template ?: self::DEFAULT_EXPIRY_TEMPLATE, [
                'business' => $business?->name,
                'owner' => $business?->owner?->name ?: $business?->resentative_name,
                'phone' => $business?->owner?->phone ?: $business?->resentative_phone,
                'plan' => $subscription->plan?->name,
                'date' => $subscription->expires_at->format('j M Y'),
            ]));

            if ($sent) {
                $count++;
            } else {
                $subscription->update(['expiry_notified_at' => $previous]);
            }
        }

        return $count;
    }

    /** Send to the admin's number now and remember the result for the settings page. */
    public function deliver(string $message): bool
    {
        $settings = AdminSmsSetting::current();

        try {
            $provider = SmsManager::make($settings->provider, $settings->api_key, $settings->sender_id)
                ?? throw new SmsException(__('SMS is not fully set up.'));
            $provider->send((string) $settings->phone, $message);
        } catch (SmsException $e) {
            Log::warning('Admin SMS not sent: '.$e->getMessage());
            $settings->update(['last_sms_at' => now(), 'last_sms_error' => $e->getMessage()]);

            return false;
        }

        $settings->update(['last_sms_at' => now(), 'last_sms_error' => null]);

        return true;
    }

    /** @param  array<string, ?string>  $values  an empty value is written as "-" */
    public static function fill(string $text, array $values): string
    {
        $replace = [];
        foreach ($values as $name => $value) {
            $replace['{'.$name.'}'] = trim((string) $value) ?: '-';
        }

        return strtr($text, $replace);
    }
}

<?php

namespace App\Services\Sms;

use App\Jobs\SendSms;
use App\Models\CarwashSetting;
use App\Models\sales;
use Illuminate\Support\Carbon;

/**
 * Texts customers about their sales and payments, following the business's SMS settings.
 * Call it after the database commit. It never throws: a failed SMS must not fail a sale.
 */
class SaleSmsNotifier
{
    public const DEFAULT_SALE_TEMPLATE = 'Dear {customer}, thank you for your purchase at {business}. Invoice {invoice}: total {total}, paid {paid}, balance {balance}.';

    public const DEFAULT_PAYMENT_TEMPLATE = 'Dear {customer}, {business} has received your payment of {amount} for invoice {invoice}. Balance: {balance}.';

    public const SALE_PLACEHOLDERS = ['customer', 'business', 'invoice', 'total', 'paid', 'balance', 'date'];

    public const PAYMENT_PLACEHOLDERS = [...self::SALE_PLACEHOLDERS, 'amount'];

    /**
     * A new sale. One SMS at most: the sale message already covers what was
     * paid, so the payment message is only used when sale messages are off.
     */
    public function saleCompleted(sales $sale): void
    {
        rescue(function () use ($sale) {
            $settings = CarwashSetting::getForBusiness($sale->business_id);
            $paid = $this->paid($sale);

            if ($settings->sms_sale_notification) {
                $this->notify($settings, $sale, $settings->sms_sale_template ?: self::DEFAULT_SALE_TEMPLATE, date: $sale->sale_date);
            } elseif ($settings->sms_payment_notification && $paid > 0) {
                $this->notify($settings, $sale, $settings->sms_payment_template ?: self::DEFAULT_PAYMENT_TEMPLATE, $paid, $sale->sale_date);
            }
        });
    }

    /** A later payment towards an existing sale. */
    public function paymentReceived(sales $sale, float $amount): void
    {
        rescue(function () use ($sale, $amount) {
            $settings = CarwashSetting::getForBusiness($sale->business_id);

            if ($settings->sms_payment_notification) {
                $this->notify($settings, $sale, $settings->sms_payment_template ?: self::DEFAULT_PAYMENT_TEMPLATE, $amount);
            }
        });
    }

    private function notify(CarwashSetting $settings, sales $sale, string $template, float $amount = 0, ?Carbon $date = null): void
    {
        $customer = $sale->customer;
        $phone = trim((string) $customer?->phone);

        if (! $settings->sms_enabled || $phone === '' || $customer->business_id !== $sale->business_id) {
            return;
        }

        SendSms::dispatchAfterResponse($sale->business_id, $phone, strtr($template, [
            '{customer}' => $customer->name,
            '{business}' => $settings->business_name ?: $sale->business?->name,
            '{invoice}' => $sale->invoice_number,
            '{total}' => $settings->money((float) $sale->total_amount),
            '{paid}' => $settings->money($this->paid($sale)),
            '{balance}' => $settings->money((float) $sale->balance_due),
            '{amount}' => $settings->money($amount),
            '{date}' => ($date ?? now())->copy()->setTimezone($settings->timezone ?: config('app.timezone'))->format($settings->date_format ?: 'Y-m-d'),
        ]), $customer->id);
    }

    /** What was paid towards the sale, without cash handed back as change. */
    private function paid(sales $sale): float
    {
        return min((float) $sale->total_paid, (float) $sale->total_amount);
    }
}

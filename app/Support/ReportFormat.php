<?php

namespace App\Support;

use App\Models\CarwashSetting;
use Carbon\CarbonInterface;

/** How the owner reports write amounts, in the currency settings of the business. */
class ReportFormat
{
    public function __construct(private CarwashSetting $settings) {}

    public static function forBusiness(string $businessId): self
    {
        return new self(CarwashSetting::where('business_id', $businessId)->first() ?? new CarwashSetting(CarwashSetting::getDefaults()));
    }

    public function money(float $amount): string
    {
        return ($amount < 0 ? '−' : '').$this->settings->money(abs($amount));
    }

    /** Without the currency, for tables with many amounts. */
    public function plain(float $amount): string
    {
        return ($amount < 0 ? '−' : '').trim(CarwashSetting::formatMoney(abs($amount), '', 'after',
            (int) ($this->settings->decimal_places ?? 2), (string) $this->settings->thousand_separator, (string) $this->settings->decimal_separator));
    }

    public function currency(): string
    {
        return (string) $this->settings->currency_symbol;
    }

    /** Without decimals, for headline numbers. */
    public function whole(float $amount): string
    {
        return ($amount < 0 ? '−' : '').CarwashSetting::formatMoney(abs($amount), (string) $this->settings->currency_symbol, (string) $this->settings->currency_position,
            0, (string) $this->settings->thousand_separator, (string) $this->settings->decimal_separator);
    }

    /** What stands before and after an amount: used while a headline number counts up. */
    public function affixes(): array
    {
        return $this->settings->currency_position === 'after' ? ['', ' '.$this->settings->currency_symbol] : [$this->settings->currency_symbol.' ', ''];
    }

    /** Short form for chart axes: 7,500 · 74K · 1.2M */
    public function compact(float $amount): string
    {
        $size = abs($amount);

        return ($amount < 0 ? '−' : '').match (true) {
            $size >= 1_000_000_000 => round($size / 1_000_000_000, 1).'B',
            $size >= 1_000_000 => round($size / 1_000_000, 1).'M',
            $size >= 10_000 => round($size / 1_000, 1).'K',
            default => number_format($size, $size == floor($size) ? 0 : 1),
        };
    }

    public function quantity(float $amount): string
    {
        return rtrim(rtrim(number_format($amount, 3), '0'), '.');
    }

    public function percent(?float $share): string
    {
        return $share === null ? '–' : $share.'%';
    }

    public function dates(CarbonInterface $from, CarbonInterface $to): string
    {
        return $from->isSameDay($to)
            ? $from->translatedFormat('j M Y')
            : $from->translatedFormat($from->year === $to->year ? 'j M' : 'j M Y').' – '.$to->translatedFormat('j M Y');
    }
}

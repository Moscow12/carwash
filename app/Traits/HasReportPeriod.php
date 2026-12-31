<?php

namespace App\Traits;

use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use Throwable;

/**
 * The period picker of the owner reports, and the earlier period they compare with.
 * Call normalisePeriod() in mount().
 */
trait HasReportPeriod
{
    #[Url]
    public $date_filter = 'this_month';

    #[Url]
    public $start_date = '';

    #[Url]
    public $end_date = '';

    public function updatedDateFilter(): void
    {
        $this->normalisePeriod();
        $this->periodChanged();
    }

    public function updatedStartDate(): void
    {
        $this->periodChanged();
    }

    public function updatedEndDate(): void
    {
        $this->periodChanged();
    }

    /** For the page itself, for example to go back to the first page of a table. */
    protected function periodChanged(): void {}

    /** Accept only known periods: the values can come from the address bar. */
    private function normalisePeriod(): void
    {
        if (! array_key_exists($this->date_filter, $this->periods())) {
            $this->date_filter = 'this_month';
        }

        if ($this->date_filter !== 'custom') {
            $this->start_date = $this->end_date = '';
        } elseif (! $this->start_date && ! $this->end_date) {
            $this->start_date = today()->startOfMonth()->toDateString();
            $this->end_date = today()->toDateString();
        }
    }

    /** @return array<string, string> */
    private function periods(): array
    {
        return [
            'today' => __('Today'),
            'yesterday' => __('Yesterday'),
            'last_7_days' => __('Last 7 Days'),
            'last_30_days' => __('Last 30 Days'),
            'this_month' => __('This Month'),
            'last_month' => __('Last Month'),
            'this_month_last_year' => __('This month last year'),
            'this_year' => __('This Year'),
            'last_year' => __('Last Year'),
            'current_fy' => __('Current financial year'),
            'last_fy' => __('Last financial year'),
            'custom' => __('Custom Range'),
        ];
    }

    /** @return array{0: Carbon, 1: Carbon} first and last day */
    private function range(): array
    {
        $today = today();
        // The financial year starts on 1 July
        $year = $today->copy()->setDate($today->month >= 7 ? $today->year : $today->year - 1, 7, 1);

        [$from, $to] = match ($this->date_filter) {
            'today' => [$today, $today],
            'yesterday' => [$today->copy()->subDay(), $today->copy()->subDay()],
            'last_7_days' => [$today->copy()->subDays(6), $today],
            'last_30_days' => [$today->copy()->subDays(29), $today],
            'this_month' => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()],
            // Without overflow: a month before 31 December is November, not 1 December
            'last_month' => [$today->copy()->subMonthNoOverflow()->startOfMonth(), $today->copy()->subMonthNoOverflow()->endOfMonth()],
            'this_month_last_year' => [$today->copy()->subYearNoOverflow()->startOfMonth(), $today->copy()->subYearNoOverflow()->endOfMonth()],
            'last_year' => [$today->copy()->subYearNoOverflow()->startOfYear(), $today->copy()->subYearNoOverflow()->endOfYear()],
            'current_fy' => [$year, $year->copy()->addYear()->subDay()],
            'last_fy' => [$year->copy()->subYear(), $year->copy()->subDay()],
            'custom' => [$this->day($this->start_date) ?? $today->copy()->startOfYear(), $this->day($this->end_date) ?? $today],
            default => [$today->copy()->startOfYear(), $today->copy()->endOfYear()],
        };

        return $from <= $to ? [$from, $to] : [$to, $from];
    }

    private function day(?string $date): ?Carbon
    {
        try {
            return $date ? Carbon::createFromFormat('!Y-m-d', $date) : null;
        } catch (Throwable) {
            return null; // half typed, or edited in the address bar
        }
    }

    /**
     * The period to compare with. An unfinished month or year is compared with the same days of the one before it.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function previousRange(Carbon $from, Carbon $to): array
    {
        $to = $to->copy()->min(today());

        if (in_array($this->date_filter, ['this_month', 'last_month'], true)) {
            $start = $from->copy()->subMonthNoOverflow();

            return [$start, $to->isLastOfMonth() ? $start->copy()->endOfMonth() : $to->copy()->subMonthNoOverflow()];
        }

        if (in_array($this->date_filter, ['this_month_last_year', 'this_year', 'last_year', 'current_fy', 'last_fy'], true)) {
            return [$from->copy()->subYearNoOverflow(), $to->copy()->subYearNoOverflow()];
        }

        $days = max(1, (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1);

        return [$from->copy()->subDays($days), $from->copy()->subDay()];
    }
}

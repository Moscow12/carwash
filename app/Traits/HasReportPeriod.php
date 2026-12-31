<?php

namespace App\Traits;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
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
            'this_week' => __('This Week'),
            'last_week' => __('Last Week'),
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
            'this_week' => [$today->copy()->startOfWeek(Carbon::MONDAY), $today->copy()->endOfWeek(Carbon::SUNDAY)],
            'last_week' => [$today->copy()->subWeek()->startOfWeek(Carbon::MONDAY), $today->copy()->subWeek()->endOfWeek(Carbon::SUNDAY)],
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
     * The period to compare with. An unfinished week, month or year is compared with the same days of the one before it.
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

        if (in_array($this->date_filter, ['this_week', 'last_week'], true)) {
            return [$from->copy()->subWeek(), $to->copy()->subWeek()];
        }

        $days = max(1, (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1);

        return [$from->copy()->subDays($days), $from->copy()->subDay()];
    }

    /**
     * Points for a line chart: one per day, or per month for more than two months, including the empty ones.
     *
     * @param  Collection<int, array<string, mixed>|object>  $days  rows with their date (Y-m-d) in $key
     * @param  callable(Collection): array<string, mixed>  $point  the values of one point, from the rows that fall in it
     * @return Collection<int, array<string, mixed>>
     */
    private function perDayOrMonth(Collection $days, string $key, Carbon $from, Carbon $to, callable $point): Collection
    {
        $monthly = $from->diffInDays($to) > 62;
        $end = $to->copy()->min(today());
        $groups = $days->groupBy(fn ($row) => substr((string) data_get($row, $key), 0, $monthly ? 7 : 10));

        $points = collect();
        for ($day = $monthly ? $from->copy()->startOfMonth() : $from->copy(); $day <= $end; $monthly ? $day->addMonth() : $day->addDay()) {
            $points->push([
                'short' => $day->translatedFormat($monthly ? 'M Y' : 'j M'),
                'label' => $day->translatedFormat($monthly ? 'F Y' : 'D, j M Y'),
            ] + $point($groups->get($day->format($monthly ? 'Y-m' : 'Y-m-d'), collect())));
        }

        return $points;
    }

    /**
     * Points for a line chart of one day, one per hour. Hours still to come are left out.
     *
     * @param  Collection<int, array<string, mixed>|object>  $rows  rows with their hour in $key
     * @param  callable(Collection): array<string, mixed>  $point  the values of one point, from the rows that fall in it
     * @return Collection<int, array<string, mixed>>
     */
    private function perHour(Collection $rows, string $key, Carbon $day, callable $point): Collection
    {
        $hours = $rows->groupBy(fn ($row) => (int) data_get($row, $key));
        $last = max($day->isToday() ? now()->hour : 23, $hours->keys()->max() ?? 0);

        // The night is only shown when something happened in it
        return collect(range(min($last, 6, $hours->keys()->min() ?? 6), $last))->map(fn (int $hour) => [
            'short' => sprintf('%02d:00', $hour),
            'label' => sprintf('%02d:00 – %02d:59', $hour, $hour),
        ] + $point($hours->get($hour, collect())));
    }
}

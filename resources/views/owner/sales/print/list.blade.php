@extends('owner.sales.print.layout')

@section('title', __('Sales Report'))

@section('content')
    @php
        $period = ($filters['from'] ?? null) || ($filters['to'] ?? null)
            ? (isset($filters['from']) ? \Carbon\Carbon::parse($filters['from'])->translatedFormat('d M Y') : __('Start')).' – '.(isset($filters['to']) ? \Carbon\Carbon::parse($filters['to'])->translatedFormat('d M Y') : __('Today'))
            : __('All dates');
    @endphp

    <x-print.header :title="__('Sales Report')" :business="$business" :meta="[
        'Period' => $period,
        'Sale status' => isset($filters['sale_status']) ? ucfirst($filters['sale_status']) : null,
        'Payment' => isset($filters['payment_status']) ? ucfirst($filters['payment_status']) : null,
        'Search' => $filters['search'] ?? null,
    ]" />

    <div class="summary">
        <div><span class="muted">{{ __('Transactions') }}</span><strong>{{ number_format($totals['count']) }}</strong></div>
        <div><span class="muted">{{ __('Total') }}</span><strong>TZS {{ number_format($totals['total'], 2) }}</strong></div>
        <div><span class="muted">{{ __('Paid') }}</span><strong class="text-success">TZS {{ number_format($totals['paid'], 2) }}</strong></div>
        <div><span class="muted">{{ __('Unpaid') }}</span><strong class="text-danger">TZS {{ number_format($totals['unpaid'], 2) }}</strong></div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 34px;">{{ __('S/N') }}</th>
                <th>{{ __('Invoice') }}</th>
                <th>{{ __('Date') }}</th>
                <th>{{ __('Customer') }}</th>
                <th class="num">{{ __('Items') }}</th>
                <th class="num">{{ __('Total') }}</th>
                <th class="num">{{ __('Paid') }}</th>
                <th class="num">{{ __('Unpaid') }}</th>
                <th>{{ __('Status') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($sales as $sale)
                @php
                    $paid = min((float) $sale->total_amount, (float) $sale->payments->sum('amount')); // without change given back
                    $unpaid = (float) $sale->total_amount - $paid;
                @endphp
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $sale->invoice_number }}</td>
                    <td>{{ $sale->sale_date?->format('d/m/Y H:i') }}</td>
                    <td>{{ $sale->customer?->name ?? __('Walk-in') }}</td>
                    <td class="num">{{ $sale->items_count }}</td>
                    <td class="num">{{ number_format($sale->total_amount, 2) }}</td>
                    <td class="num">{{ number_format($paid, 2) }}</td>
                    <td class="num {{ $unpaid > 0 ? 'text-danger' : '' }}">{{ number_format($unpaid, 2) }}</td>
                    <td>
                        <span class="badge {{ $sale->sale_status === 'canceled' ? 'canceled' : $sale->payment_status }}">
                            {{ $sale->sale_status === 'canceled' ? __('Canceled') : __(ucfirst($sale->payment_status)) }}
                        </span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="muted" style="text-align: center; padding: 24px;">{{ __('No sales match these filters.') }}</td>
                </tr>
            @endforelse
        </tbody>
        @if($sales->isNotEmpty())
            <tfoot>
                <tr>
                    <td colspan="5">{{ __('Total') }} ({{ trans_choice(':count sale|:count sales', $totals['count']) }})</td>
                    <td class="num">{{ number_format($totals['total'], 2) }}</td>
                    <td class="num">{{ number_format($totals['paid'], 2) }}</td>
                    <td class="num">{{ number_format($totals['unpaid'], 2) }}</td>
                    <td></td>
                </tr>
            </tfoot>
        @endif
    </table>
    @if(($filters['sale_status'] ?? null) !== 'canceled' && $sales->contains('sale_status', 'canceled'))
        <p class="muted">{{ __('Canceled sales are listed but not counted in the totals.') }}</p>
    @endif
@endsection

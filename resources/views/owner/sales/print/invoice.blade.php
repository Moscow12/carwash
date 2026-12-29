@extends('owner.sales.print.layout')

@section('title', __('Invoice').' '.$sale->invoice_number)

@section('content')
    @php $settings = $sale->business?->settings; @endphp

    <x-print.header :title="__('Invoice')" :business="$sale->business" :meta="[
        'No' => $sale->invoice_number,
        'Date' => $sale->sale_date?->translatedFormat('d M Y H:i'),
    ]">
        <div>
            <span class="badge {{ $sale->sale_status === 'canceled' ? 'canceled' : $sale->payment_status }}">
                {{ $sale->sale_status === 'canceled' ? __('Canceled') : __(ucfirst($sale->payment_status)) }}
            </span>
        </div>
    </x-print.header>

    <div class="summary">
        <div>
            <span class="muted">{{ __('Bill to') }}</span>
            <strong>{{ $sale->customer?->name ?? __('Walk-in Customer') }}</strong>
            @if($sale->customer?->phone)<span class="muted">{{ $sale->customer->phone }}</span>@endif
        </div>
        <div>
            <span class="muted">{{ __('Served by') }}</span>
            <strong>{{ $sale->items->first()?->staff?->name ?? $sale->user?->name ?? '-' }}</strong>
            <span class="muted">{{ __('Cashier') }}: {{ $sale->user?->name ?? '-' }}</span>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 34px;">{{ __('S/N') }}</th>
                <th>{{ __('Item') }}</th>
                <th>{{ __('Plate No.') }}</th>
                <th class="num">{{ __('Qty') }}</th>
                <th class="num">{{ __('Unit Price') }}</th>
                <th class="num">{{ __('Discount') }}</th>
                <th class="num">{{ __('Amount') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sale->items as $line)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $line->item?->name ?? '-' }}@include('livewire.owner.partials.batch-lines', ['dispensed' => $line->dispensed->toArray()])</td>
                    <td>{{ $line->plate_number ?: '-' }}</td>
                    <td class="num">{{ rtrim(rtrim(number_format($line->quantity, 3), '0'), '.') }}</td>
                    <td class="num">{{ number_format($line->price, 2) }}</td>
                    <td class="num">{{ number_format($line->discount ?? 0, 2) }}</td>
                    <td class="num">{{ number_format(($line->price * $line->quantity) - ($line->discount ?? 0), 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="6">{{ __('Total') }}</td>
                <td class="num">TZS {{ number_format($sale->total_amount, 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <table style="width: 55%; margin: 14px 0 0 auto;">
        <thead>
            <tr>
                <th>{{ __('Payment') }}</th>
                <th>{{ __('Date') }}</th>
                <th class="num">{{ __('Amount') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($sale->payments as $payment)
                <tr>
                    <td>{{ $payment->paymentMethod?->name ?? __('Payment') }}</td>
                    <td>{{ $payment->payment_date ? \Carbon\Carbon::parse($payment->payment_date)->format('d/m/Y') : '-' }}</td>
                    <td class="num">{{ number_format($payment->amount, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="muted">{{ __('No payments yet') }}</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2">{{ __('Paid') }}</td>
                <td class="num text-success">TZS {{ number_format($paid, 2) }}</td>
            </tr>
            <tr>
                <td colspan="2">{{ __('Balance due') }}</td>
                <td class="num {{ $balance > 0 ? 'text-danger' : '' }}">TZS {{ number_format($balance, 2) }}</td>
            </tr>
        </tfoot>
    </table>

    @if($settings?->receipt_footer)
        <p class="muted" style="margin-top: 18px; text-align: center;">{!! nl2br(e($settings->receipt_footer)) !!}</p>
    @else
        <p class="muted" style="margin-top: 18px; text-align: center;">{{ __('Thank you for your business!') }}</p>
    @endif
@endsection

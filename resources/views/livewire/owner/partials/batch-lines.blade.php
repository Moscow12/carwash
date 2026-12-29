{{-- Batches a sale line was dispensed from. $dispensed: ledger rows with their batch, as arrays --}}
@foreach($dispensed ?? [] as $row)
    @if($row['batch'] ?? null)
        <small class="d-block text-muted batch-line">{{ __('Batch') }} {{ $row['batch']['batch_no'] }} · {{ __('Exp') }} {{ \Illuminate\Support\Carbon::parse($row['batch']['expiry_date'])->format('d/m/Y') }}@if(count($dispensed) > 1) × {{ abs((float) $row['quantity_changed']) }}@endif</small>
    @endif
@endforeach

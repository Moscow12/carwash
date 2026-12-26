<div>
    @if($customer)
        <style>
            .history-backdrop { position: fixed; inset: 0; z-index: 1050; background: rgba(0, 0, 0, .5); animation: history-fade .2s ease-out; }
            .history-panel { position: absolute; top: 0; right: 0; bottom: 0; width: min(560px, 100%); display: flex; flex-direction: column; background: var(--ds-body-bg); box-shadow: -12px 0 32px rgba(0, 0, 0, .2); animation: history-slide .25s ease-out; }
            .history-body { flex: 1; overflow-y: auto; }
            .history-figures { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
            .history-figures > div { padding: 10px 12px; border: 1px solid var(--ds-border-color); border-radius: 12px; }
            .history-entry { padding: 12px 0; border-bottom: 1px solid var(--ds-border-color); }
            .history-entry:last-child { border-bottom: 0; }
            .history-panel .num { white-space: nowrap; font-variant-numeric: tabular-nums; }
            @keyframes history-fade { from { opacity: 0; } }
            @keyframes history-slide { from { transform: translateX(60px); opacity: 0; } }
            @media (prefers-reduced-motion: reduce) { .history-backdrop, .history-panel { animation: none; } }
        </style>
        @php
            $money = fn ($amount) => 'TZS '.number_format((float) $amount);
        @endphp
        <div class="history-backdrop" x-data x-on:click.self="$wire.close()" x-on:keydown.escape.window="$wire.close()">
            <section class="history-panel" role="dialog" aria-modal="true" aria-label="{{ __('History of') }} {{ $customer->name }}">
                <header class="p-4 pb-3 border-bottom">
                    <div class="d-flex justify-content-between gap-3 mb-3">
                        <div>
                            <h5 class="mb-1">{{ $customer->name }}</h5>
                            <div class="small text-muted">{{ $customer->phone }} · {{ $customer->business?->name }}</div>
                        </div>
                        <button type="button" class="btn-close" wire:click="close" aria-label="{{ __('Close') }}"></button>
                    </div>

                    @if($customer->debt > 0)
                        <div class="alert alert-danger d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 mb-3">
                            <span><i class="ti ti-alert-circle me-1"></i> {{ __('Owes') }} <strong class="num">{{ $money($customer->debt) }}</strong></span>
                            @can('send_customer_sms')
                                <button type="button" class="btn btn-sm btn-danger" x-on:click="$dispatch('compose-sms', { ids: ['{{ $customer->id }}'], preset: 'debt' }); $wire.close()"><i class="ti ti-message me-1"></i> {{ __('Send reminder') }}</button>
                            @endcan
                        </div>
                    @else
                        <div class="alert alert-success py-2 mb-3"><i class="ti ti-circle-check me-1"></i> {{ __('No debt') }}</div>
                    @endif

                    <div class="history-figures">
                        <div><small class="text-muted d-block">{{ __('Bought in total') }}</small><strong class="num">{{ $money($totalSpent) }}</strong></div>
                        <div><small class="text-muted d-block">{{ __('Sales') }}</small><strong>{{ number_format($salesCount) }}</strong></div>
                        <div><small class="text-muted d-block">{{ __('Last sale') }}</small><strong class="num">{{ $lastSale?->sale_date?->translatedFormat('j M Y') ?? __('Never') }}</strong></div>
                    </div>
                </header>

                <div class="px-4 pt-3">
                    <ul class="nav nav-pills gap-1">
                        <li class="nav-item"><button type="button" wire:click="$set('tab', 'sales')" class="nav-link {{ $tab === 'sales' ? 'active' : '' }}"><i class="ti ti-receipt me-1"></i> {{ __('Sales') }}</button></li>
                        <li class="nav-item"><button type="button" wire:click="$set('tab', 'messages')" class="nav-link {{ $tab === 'messages' ? 'active' : '' }}"><i class="ti ti-message me-1"></i> {{ __('Messages') }}</button></li>
                    </ul>
                </div>

                <div class="history-body px-4 py-2" wire:loading.class="opacity-50">
                    @if($sales)
                        @forelse($sales as $sale)
                            @php
                                $due = in_array($sale->payment_status, ['unpaid', 'partial'], true) && $sale->sale_status !== 'canceled'
                                    ? max(0, (float) $sale->total_amount - (float) $sale->payments_sum_amount) : 0;
                            @endphp
                            <div class="history-entry" wire:key="history-sale-{{ $sale->id }}">
                                <div class="d-flex justify-content-between gap-3">
                                    <div>
                                        <div class="fw-semibold">{{ $sale->sale_date?->translatedFormat('D, j M Y · H:i') }}</div>
                                        <div class="small text-muted">{{ $sale->items->map(fn ($line) => ($line->item?->name ?? __('Item')).((float) $line->quantity != 1 ? ' × '.((float) $line->quantity) : ''))->implode(', ') ?: __('No items') }}</div>
                                        @can('view_sale')
                                            <a class="small" href="{{ route('owner.sales.invoice', $sale->id) }}" target="_blank" rel="noopener">{{ $sale->invoice_number }}</a>
                                        @else
                                            <span class="small text-muted">{{ $sale->invoice_number }}</span>
                                        @endcan
                                    </div>
                                    <div class="text-end">
                                        <div class="fw-bold num">{{ $money($sale->total_amount) }}</div>
                                        @if($sale->sale_status === 'canceled')
                                            <span class="badge bg-secondary">{{ __('Canceled') }}</span>
                                        @else
                                            <span class="badge bg-{{ $sale->payment_status_badge_class }}">{{ __(ucfirst($sale->payment_status)) }}</span>
                                        @endif
                                        @if($due > 0)<div class="small text-danger fw-semibold num mt-1">{{ __('Owes') }} {{ $money($due) }}</div>@endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-muted py-5"><i class="ti ti-receipt-off fs-1 d-block mb-2"></i>{{ __('No sales yet.') }}</div>
                        @endforelse
                        {{ $sales->links() }}
                    @elseif($messages)
                        @forelse($messages as $message)
                            <div class="history-entry" wire:key="history-message-{{ $message->id }}">
                                <div class="d-flex justify-content-between gap-3 mb-1">
                                    <small class="text-muted">{{ ($message->sent_at ?? $message->created_at)->translatedFormat('D, j M Y · H:i') }}</small>
                                    <span class="badge bg-{{ ['sent' => 'success', 'delivered' => 'success', 'failed' => 'danger'][$message->status] ?? 'secondary' }}">{{ __(ucfirst($message->status)) }}</span>
                                </div>
                                <div style="white-space: pre-line; overflow-wrap: anywhere;">{{ $message->body }}</div>
                                @if($message->error_message)<small class="text-danger">{{ $message->error_message }}</small>@endif
                            </div>
                        @empty
                            <div class="text-center text-muted py-5"><i class="ti ti-message-off fs-1 d-block mb-2"></i>{{ __('No messages sent yet.') }}</div>
                        @endforelse
                        {{ $messages->links() }}
                    @endif
                </div>
            </section>
        </div>
    @endif
</div>

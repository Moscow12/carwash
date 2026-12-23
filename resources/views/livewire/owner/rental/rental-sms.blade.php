<div>
    @if($businessId)
        @php
            $about = [
                'start' => ['ti-file-check', __('New contract'), __('Sent when you activate an agreement, with its start and end date.')],
                'payment' => ['ti-cash', __('Rent received'), __('Makes SMS the ready choice when you record a payment. You can still change it each time.')],
                'ending' => ['ti-calendar-exclamation', __('Contract ending soon'), __('Sent once, this many days before the end date.')],
                'ended' => ['ti-calendar-x', __('Contract ended'), __('Sent the day after the end date, or when you terminate the agreement.')],
            ];
            $placeholderNames = [
                'customer' => __('Tenant'), 'business' => __('Rental Business'), 'property' => __('Property'), 'unit' => __('Unit'), 'rent' => __('Monthly Rent'),
                'deposit' => __('Deposit'), 'start' => __('Start Date'), 'end' => __('End Date'), 'amount' => __('Amount'), 'month' => __('Month'), 'balance' => __('Balance'), 'days' => __('Days left'),
            ];
        @endphp
        <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" aria-label="{{ __('SMS to tenants') }}" style="background: rgba(0, 0, 0, .5);">
            <style>
                .tenant-sms .message { border: 1px solid var(--ds-border-color); border-radius: 14px; padding: 16px; margin-bottom: 12px; transition: border-color .2s; }
                .tenant-sms .message.on { border-color: var(--ds-primary); }
                .tenant-sms .bubble { padding: 10px 14px; border-radius: 16px 16px 16px 4px; background: var(--ds-primary-bg-subtle); color: var(--ds-emphasis-color); white-space: pre-line; overflow-wrap: anywhere; font-size: .875rem; }
            </style>
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg tenant-sms">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="ti ti-message me-2"></i>{{ __('SMS to tenants') }}</h5>
                        <button type="button" class="btn-close" wire:click="close" aria-label="{{ __('Close') }}"></button>
                    </div>
                    <div class="modal-body">
                        <ul class="nav nav-pills gap-1 mb-3">
                            <li class="nav-item"><button type="button" wire:click="$set('tab', 'messages')" class="nav-link {{ $tab === 'messages' ? 'active' : '' }}">{{ __('Messages') }}</button></li>
                            <li class="nav-item"><button type="button" wire:click="$set('tab', 'sent')" class="nav-link {{ $tab === 'sent' ? 'active' : '' }}">{{ __('Sent') }}</button></li>
                        </ul>

                        @if(session()->has('rental-sms-saved'))
                            <div class="alert alert-success py-2"><i class="ti ti-check me-1"></i>{{ session('rental-sms-saved') }}</div>
                        @endif
                        @unless($ready)
                            <div class="alert alert-warning">
                                {{ __('SMS is not set up for this business yet, so nothing will be sent.') }}
                                @can('view_settings')<a href="{{ route('owner.settings') }}" class="alert-link">{{ __('Set it up in Settings') }}</a>@endcan
                            </div>
                        @endunless

                        @if($tab === 'messages')
                            <div class="mb-3" style="max-width: 260px;">
                                <label class="form-label" for="rentalSmsLanguage">{{ __('Language of the messages') }}</label>
                                <select id="rentalSmsLanguage" wire:model.live="language" class="form-select">
                                    @foreach(\App\Models\User::LANGUAGES as $code => $name)
                                        <option value="{{ $code }}">{{ $name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            @foreach($about as $key => [$icon, $title, $help])
                                <div class="message {{ $enabled[$key] ?? false ? 'on' : '' }}" wire:key="rental-sms-{{ $key }}">
                                    <div class="d-flex justify-content-between gap-3">
                                        <label for="rentalSms-{{ $key }}">
                                            <span class="fw-semibold d-block"><i class="ti {{ $icon }} me-1 text-primary"></i>{{ $title }}</span>
                                            <small class="text-muted">{{ $help }}</small>
                                        </label>
                                        <div class="form-check form-switch">
                                            <input type="checkbox" role="switch" class="form-check-input" id="rentalSms-{{ $key }}" wire:model.live="enabled.{{ $key }}">
                                        </div>
                                    </div>
                                    @if($enabled[$key] ?? false)
                                        <div class="mt-3">
                                            @if($key === 'ending')
                                                <div class="input-group mb-3" style="max-width: 220px;">
                                                    <input type="number" min="1" max="90" wire:model.live.debounce.400ms="days_before" class="form-control @error('days_before') is-invalid @enderror" aria-label="{{ __('days before') }}">
                                                    <span class="input-group-text">{{ __('days before') }}</span>
                                                </div>
                                                @error('days_before') <div class="text-danger small mb-2">{{ $message }}</div> @enderror
                                            @endif
                                            <div x-data="{
                                                insert(text) {
                                                    const box = this.$refs.text;
                                                    if (/[^\s(]$/.test(box.value.slice(0, box.selectionStart))) text = ' ' + text;
                                                    box.setRangeText(text, box.selectionStart, box.selectionEnd, 'end');
                                                    box.dispatchEvent(new Event('input', { bubbles: true }));
                                                    box.focus();
                                                }
                                            }">
                                                <textarea x-ref="text" wire:model.live.debounce.400ms="texts.{{ $key }}" rows="3" maxlength="480" class="form-control @error('texts.'.$key) is-invalid @enderror" aria-label="{{ $title }}"></textarea>
                                                @error('texts.'.$key) <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                <div class="d-flex flex-wrap gap-1 my-2">
                                                    @foreach(\App\Services\Sms\RentalSmsNotifier::PLACEHOLDERS[$key] as $placeholder)
                                                        <button type="button" class="btn btn-sm btn-light py-0" x-on:click="insert(@js('{'.$placeholder.'}'))">+ {{ $placeholderNames[$placeholder] }}</button>
                                                    @endforeach
                                                </div>
                                            </div>
                                            <div class="d-flex justify-content-between small text-muted mb-1">
                                                <span>{{ __('Example') }}</span>
                                                <span>{{ $previews[$key]['parts'] }} SMS · <a href="#" wire:click.prevent="restoreText('{{ $key }}')">{{ __('Use standard text') }}</a></span>
                                            </div>
                                            <div class="bubble">{{ $previews[$key]['text'] }}</div>
                                        </div>
                                    @endif
                                </div>
                            @endforeach

                            @if(($enabled['ending'] ?? false) || ($enabled['ended'] ?? false))
                                <small class="{{ $checkIsLate ? 'text-danger' : 'text-muted' }}">
                                    <i class="ti ti-clock me-1"></i>
                                    @if(! $checkedAt)
                                        {{ __('End dates are checked every day, but the check has not run yet. The server needs its scheduler (cron) switched on.') }}
                                    @elseif($checkIsLate)
                                        {{ __('End dates were last checked on :date. The server\'s scheduler (cron) seems to have stopped.', ['date' => $checkedAt->translatedFormat('j M Y')]) }}
                                    @else
                                        {{ __('End dates were last checked on :date.', ['date' => $checkedAt->translatedFormat('j M Y')]) }}
                                    @endif
                                </small>
                            @endif
                        @else
                            @forelse($sent as $log)
                                <div class="border-bottom py-2" wire:key="rental-log-{{ $log->id }}">
                                    <div class="d-flex justify-content-between gap-2">
                                        <span class="fw-semibold">{{ $log->customer?->name ?? $log->recipient }} <small class="text-muted fw-normal">{{ $log->recipient }} · {{ $log->created_at->translatedFormat('j M Y') }}</small></span>
                                        <span><span class="badge bg-{{ $log->status === 'sent' ? 'success' : ($log->status === 'failed' ? 'danger' : 'secondary') }}">{{ $log->status === 'sent' ? __('Sent') : ($log->status === 'failed' ? __('Not sent') : __('Waiting')) }}</span></span>
                                    </div>
                                    <div class="small">{{ $log->body }}</div>
                                    @if($log->error_message)<small class="text-danger">{{ $log->error_message }}</small>@endif
                                </div>
                            @empty
                                <div class="text-center text-muted py-5"><i class="ti ti-message-off fs-1 d-block mb-2"></i>{{ __('No SMS sent to tenants yet.') }}</div>
                            @endforelse
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" wire:click="close">{{ __('Close') }}</button>
                        @if($tab === 'messages')
                            <button type="button" class="btn btn-primary" wire:click="save" wire:loading.attr="disabled"><i class="ti ti-check me-1"></i>{{ __('Save') }}</button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

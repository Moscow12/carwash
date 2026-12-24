<div>
    @if($step !== 'closed')
        <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" aria-label="{{ __('Send SMS') }}" style="background: rgba(0, 0, 0, .5);">
            <style>
                .sms-bubble { max-width: 90%; padding: 10px 14px; border-radius: 16px 16px 16px 4px; background: var(--ds-primary-bg-subtle); color: var(--ds-emphasis-color); white-space: pre-line; overflow-wrap: anywhere; }
                .sms-progress { height: 12px; border-radius: 999px; background: var(--ds-secondary-bg); overflow: hidden; }
                .sms-progress > span { display: block; height: 100%; border-radius: 999px; background: var(--ds-primary); transition: width .4s; }
            </style>
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content border-0 shadow">
                    @if($step === 'compose')
                        <div class="modal-header">
                            <h5 class="modal-title"><i class="ti ti-message me-2"></i>
                                {{ $chosen === 1 && $previewFor ? __('SMS to :name', ['name' => $previewFor->name]) : trans_choice('SMS to :count customer|SMS to :count customers', $chosen) }}
                            </h5>
                            <button type="button" class="btn-close" wire:click="close" aria-label="{{ __('Close') }}"></button>
                        </div>
                        <div class="modal-body">
                            <div class="d-flex flex-wrap gap-2 mb-3" role="group" aria-label="{{ __('Start from') }}">
                                @foreach(\App\Livewire\Owner\Customers\SmsComposer::PRESETS as $key => $option)
                                    <button type="button" wire:click="usePreset('{{ $key }}')" class="btn btn-sm rounded-pill {{ $preset === $key ? 'btn-primary' : 'btn-outline-secondary' }}"><i class="ti {{ $option['icon'] }} me-1"></i>{{ __($option['label']) }}</button>
                                @endforeach
                            </div>

                            <div x-data="{
                                insert(text) {
                                    const box = this.$refs.message;
                                    box.setRangeText(text, box.selectionStart, box.selectionEnd, 'end');
                                    box.dispatchEvent(new Event('input', { bubbles: true }));
                                    box.focus();
                                }
                            }">
                                <label class="form-label" for="smsMessage">{{ __('Message') }}</label>
                                <textarea id="smsMessage" x-ref="message" wire:model.live.debounce.400ms="message" rows="5" maxlength="480" class="form-control @error('message') is-invalid @enderror" placeholder="{{ __('Type your message...') }}"></textarea>
                                @error('message') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <div class="d-flex flex-wrap align-items-center gap-2 mt-2 small">
                                    <span class="text-muted">{{ __('Add') }}:</span>
                                    @foreach(['{customer}' => __('Customer name'), '{business}' => __('Business name'), '{balance}' => __('Debt')] as $placeholder => $placeholderLabel)
                                        <button type="button" class="btn btn-sm btn-light" x-on:click="insert(@js($placeholder))">{{ $placeholderLabel }}</button>
                                    @endforeach
                                </div>
                            </div>

                            @if($preview)
                                <div class="mt-4">
                                    <div class="small text-muted mb-2">{{ __('What :preview_for will read', ['preview_for' => $previewFor->name]) }}</div>
                                    <div class="sms-bubble">{{ $preview }}</div>
                                </div>
                            @endif

                            @if($skipped !== [])
                                <div class="alert alert-warning mt-4 mb-0">
                                    @foreach($skipped as $reason => $count)
                                        <div><strong>{{ number_format($count) }}</strong> {{ __('will be left out') }}: {{ $reason }}.</div>
                                    @endforeach
                                    @if(isset($skipped['SMS is not set up for their business']))
                                        @can('view_settings')
                                            <a href="{{ route('owner.settings') }}" class="alert-link">{{ __('Set up SMS in Settings') }}</a>
                                        @endcan
                                    @endif
                                </div>
                            @endif
                        </div>
                        <div class="modal-footer justify-content-between">
                            <span class="small text-muted">
                                @if($smsCount > 0) {{ __('About :count SMS charged to your SMS account', ['count' => number_format($smsCount)]) }} @endif
                            </span>
                            <span class="d-flex gap-2">
                                <button type="button" class="btn btn-light" wire:click="close">{{ __('Cancel') }}</button>
                                <button type="button" class="btn btn-primary" wire:click="send" wire:loading.attr="disabled" wire:target="send,message,usePreset" @disabled($recipients->isEmpty())>
                                    <i class="ti ti-send me-1"></i> {{ __('Send to') }} {{ number_format($recipients->count()) }}
                                </button>
                            </span>
                        </div>
                    @elseif($step === 'sending')
                        {{-- The browser asks for one batch after another until none are left --}}
                        <div class="modal-body text-center p-5" wire:key="sms-sending"
                             x-data="{ lost: false, async run() { this.lost = false; try { while (await $wire.sendNextBatch()) {} } catch (error) { this.lost = true } } }"
                             x-init="run()" x-on:beforeunload.window="$event.preventDefault()">
                            <h5 class="mb-1">{{ __('Sending messages') }}</h5>
                            <p class="text-muted" aria-live="polite">{{ __(':position of :total done. Keep this page open.', ['position' => number_format($position), 'total' => number_format($total)]) }}</p>
                            <div class="sms-progress mb-4" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $total }}" aria-valuenow="{{ $position }}"><span style="width: {{ max(3, round($position / max(1, $total) * 100)) }}%"></span></div>
                            <div x-show="lost" x-cloak class="alert alert-warning">
                                {{ __('The connection was lost.') }}
                                <button type="button" class="btn btn-sm btn-warning ms-2" x-on:click="run()">{{ __('Continue') }}</button>
                            </div>
                            <button type="button" class="btn btn-outline-secondary btn-sm" wire:click="stop">{{ __('Stop') }}</button>
                        </div>
                    @else
                        <div class="modal-body p-4">
                            <div class="text-center mb-3">
                                <i class="ti ti-{{ $sentCount > 0 ? 'circle-check text-success' : 'alert-circle text-danger' }} d-block mb-2" style="font-size: 3rem;"></i>
                                <h5 class="mb-1">{{ trans_choice(':sent of :count message sent|:sent of :count messages sent', $total, ['sent' => number_format($sentCount)]) }}</h5>
                                <p class="text-muted mb-0">{{ __('You can see each message in the customer\'s history.') }}</p>
                            </div>
                            @if($failures->isNotEmpty())
                                <div class="alert alert-danger mb-0" style="max-height: 240px; overflow-y: auto;">
                                    <strong>{{ __('Not sent') }}:</strong>
                                    @foreach($failures as $failure)
                                        <div class="small mt-1" wire:key="failure-{{ $failure->id }}">{{ $failure->customer?->name ?? $failure->recipient }}: {{ $failure->error_message }}</div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-primary" wire:click="close">{{ __('Done') }}</button></div>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>

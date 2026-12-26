<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">{{ __('SMS Settings') }}</h5>
    </div>
    <div class="card-body">
        @if (session()->has('sms-success'))
            <div class="alert alert-success py-2"><i class="ti ti-check me-2"></i>{{ session('sms-success') }}</div>
        @endif
        @if (session()->has('sms-error'))
            <div class="alert alert-danger py-2"><i class="ti ti-alert-circle me-2"></i>{{ session('sms-error') }}</div>
        @endif

        <p class="text-muted">{{ __('Get an SMS when a new user registers or a business license expires.') }}</p>

        <form wire:submit.prevent="save">
            <div class="row g-3">
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input type="checkbox" role="switch" wire:model.live="enabled" class="form-check-input" id="adminSmsEnabled">
                        <label class="form-check-label" for="adminSmsEnabled">{{ __('Enable SMS Notifications') }}</label>
                    </div>
                </div>

                @if ($enabled)
                    <div class="col-md-6">
                        <label class="form-label" for="adminSmsPhone">{{ __('Phone number that receives the alerts') }}</label>
                        <input type="tel" id="adminSmsPhone" wire:model="phone" maxlength="20" class="form-control @error('phone') is-invalid @enderror" placeholder="0712345678">
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="adminSmsProvider">{{ __('SMS Provider') }}</label>
                        <select id="adminSmsProvider" wire:model.live="provider" class="form-select @error('provider') is-invalid @enderror">
                            <option value="">{{ __('Select Provider') }}</option>
                            @foreach ($providers as $key => $option)
                                <option value="{{ $key }}" wire:key="admin-sms-provider-{{ $key }}">{{ $option['label'] }}</option>
                            @endforeach
                        </select>
                        @error('provider')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="adminSmsSender">{{ __('Sender ID') }}</label>
                        <input type="text" id="adminSmsSender" wire:model="sender_id" class="form-control @error('sender_id') is-invalid @enderror">
                        @error('sender_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if ($providers[$provider]['sender_hint'] ?? null)
                            <small class="text-muted">{{ __($providers[$provider]['sender_hint']) }}</small>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="adminSmsKey">{{ __('API Key') }}</label>
                        <input type="password" id="adminSmsKey" wire:model="api_key" autocomplete="new-password" class="form-control @error('api_key') is-invalid @enderror" placeholder="{{ $keySaved ? __('Saved. Leave blank to keep it') : __('Enter API key') }}">
                        @error('api_key')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    @foreach ($messages as $key => $item)
                        <div class="col-12" wire:key="admin-sms-{{ $key }}">
                            <div class="border rounded p-3">
                                <div class="d-flex justify-content-between gap-3">
                                    <label for="adminSms-{{ $key }}">
                                        <span class="fw-semibold d-block"><i class="ti {{ $item['icon'] }} me-1 text-primary"></i>{{ $item['title'] }}</span>
                                        <small class="text-muted">{{ $item['help'] }}</small>
                                    </label>
                                    <div class="form-check form-switch">
                                        <input type="checkbox" role="switch" class="form-check-input" id="adminSms-{{ $key }}" wire:model.live="notify_{{ $key }}">
                                    </div>
                                </div>
                                @if ($item['on'])
                                    <textarea wire:model.live.debounce.400ms="{{ $key }}_template" rows="3" maxlength="480" class="form-control mt-3 @error($key.'_template') is-invalid @enderror" aria-label="{{ $item['title'] }}"></textarea>
                                    @error($key.'_template')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    <small class="text-muted d-block mt-1">{{ __('You can use') }}: {{ '{'.implode('} {', $item['placeholders']).'}' }}</small>
                                    <div class="d-flex justify-content-between small text-muted mt-3 mb-1">
                                        <span>{{ __('Example') }}</span>
                                        <span>{{ $item['preview']['parts'] }} SMS · <a href="#" wire:click.prevent="restoreText('{{ $key }}')">{{ __('Use standard text') }}</a></span>
                                    </div>
                                    <div class="bg-light rounded p-2 small text-break" style="white-space: pre-line;">{{ $item['preview']['text'] }}</div>
                                    @if ($key === 'expiry')
                                        <small class="d-block mt-2 {{ $checkIsLate ? 'text-danger' : 'text-muted' }}">
                                            <i class="ti ti-clock me-1"></i>
                                            @if (! $settings->expiry_checked_at)
                                                {{ __('End dates are checked every day, but the check has not run yet. The server needs its scheduler (cron) switched on.') }}
                                            @elseif ($checkIsLate)
                                                {{ __('End dates were last checked on :date. The server\'s scheduler (cron) seems to have stopped.', ['date' => $settings->expiry_checked_at->translatedFormat('j M Y')]) }}
                                            @else
                                                {{ __('End dates were last checked on :date.', ['date' => $settings->expiry_checked_at->translatedFormat('j M Y')]) }}
                                            @endif
                                        </small>
                                    @endif
                                @endif
                            </div>
                        </div>
                    @endforeach
                @endif

                <div class="col-12 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.remove wire:target="save"><i class="ti ti-device-floppy me-1"></i>{{ __('Save Settings') }}</span>
                        <span wire:loading wire:target="save">{{ __('Saving...') }}</span>
                    </button>
                    @if ($settings->isReady())
                        <button type="button" wire:click="sendTest" wire:loading.attr="disabled" wire:target="sendTest" class="btn btn-outline-primary">
                            <i class="ti ti-send me-1"></i>{{ __('Send a test SMS') }}
                        </button>
                    @endif
                </div>
                @if ($settings->isReady())
                    <div class="col-12">
                        <small class="text-muted">{{ __('Uses the saved settings and is charged to your SMS account.') }}</small>
                    </div>
                @endif
                @if ($settings->last_sms_at)
                    <div class="col-12 small {{ $settings->last_sms_error ? 'text-danger' : 'text-success' }}">
                        <i class="ti ti-{{ $settings->last_sms_error ? 'circle-x' : 'circle-check' }} me-1"></i>
                        {{ __('Last SMS') }} {{ $settings->last_sms_at->diffForHumans() }}: {{ $settings->last_sms_error ?: __('Sent') }}
                    </div>
                @endif
            </div>
        </form>
    </div>
</div>

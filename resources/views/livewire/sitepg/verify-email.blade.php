<div>
    <section class="hero-section" style="min-height: 100vh; display: flex; align-items: center;">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6 col-md-8">
                    <div class="auth-card">
                        <div class="p-4 p-lg-5">
                            @if (session('success'))
                                <div class="alert alert-success" role="alert">
                                    <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
                                </div>
                            @endif
                            @if (session('error'))
                                <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
                            @endif

                            @if ($user->hasVerifiedEmail())
                                <div class="text-center">
                                    <i class="fas fa-circle-check text-success mb-3" style="font-size: 3rem;"></i>
                                    <h3 class="fw-bold mb-2">{{ __('Email Verified') }}</h3>
                                    <p class="text-muted">{{ __('Your email address is verified. You can now use the system.') }}</p>
                                    <a href="{{ $user->dashboardUrl() }}" class="btn btn-bims btn-lg w-100">{{ __('Go to Dashboard') }}</a>
                                </div>
                            @else
                                <div class="text-center mb-4">
                                    <i class="fas fa-envelope text-info mb-3" style="font-size: 3rem;"></i>
                                    <h3 class="fw-bold mb-2">{{ __('Verify Your Email') }}</h3>
                                    <p class="text-muted mb-1">{{ $hasCode ? __('Enter the 6-digit code we sent to:') : __('We will send a 6-digit code to:') }}</p>
                                    <p class="fw-bold mb-1">{{ $user->email }}</p>
                                    @if ($hasCode)
                                        <p class="text-muted small">{{ __('If you do not see the email, check your spam folder.') }}</p>
                                    @endif
                                </div>

                                {{-- Outside the form, which disappears together with an expired code --}}
                                @error('code')
                                    <div class="text-danger small mb-2" role="alert">{{ $message }}</div>
                                @enderror
                                @if ($hasCode)
                                    <form wire:submit="verify" class="mb-3">
                                        <label for="verify-code" class="visually-hidden">{{ __('Verification code') }}</label>
                                        <input type="text" id="verify-code" wire:model="code" inputmode="numeric" autocomplete="one-time-code" maxlength="10" placeholder="000000" autofocus
                                               class="form-control form-control-site text-center fw-bold fs-3 mb-2 @error('code') is-invalid @enderror" style="letter-spacing: .4em;">
                                        <button type="submit" class="btn btn-bims btn-lg w-100" wire:loading.attr="disabled" wire:target="verify">
                                            <span wire:loading.remove wire:target="verify">{{ __('Verify Email') }}</span>
                                            <span wire:loading wire:target="verify">{{ __('Checking...') }}</span>
                                        </button>
                                    </form>
                                @endif

                                <button type="button" wire:click="resend" class="btn {{ $hasCode ? 'btn-outline-secondary' : 'btn-bims btn-lg' }} w-100"
                                        wire:loading.attr="disabled" wire:target="resend">
                                    <span wire:loading.remove wire:target="resend">{{ $hasCode ? __('Send a New Code') : __('Send Code') }}</span>
                                    <span wire:loading wire:target="resend">{{ __('Sending...') }}</span>
                                </button>
                                @error('resend')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror

                                <hr class="my-4">

                                <form wire:submit.prevent="changeEmail">
                                    <label for="verify-email" class="form-label fw-semibold">{{ __('Wrong address? Correct it here') }}</label>
                                    <div class="input-group">
                                        <input type="email" id="verify-email" autocomplete="email" wire:model="email"
                                               class="form-control form-control-site @error('email') is-invalid @enderror">
                                        <button type="submit" class="btn btn-outline-secondary"
                                                wire:loading.attr="disabled" wire:target="changeEmail">{{ __('Change Email') }}</button>
                                    </div>
                                    @error('email')
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                </form>
                            @endif

                            @if (! $user->hasVerifiedEmail() && ! $user->mustVerifyEmailNow())
                                <div class="text-center mt-4">
                                    <a href="{{ $user->dashboardUrl() }}" class="text-decoration-none">{{ __('Back to Dashboard') }}</a>
                                </div>
                            @endif

                            <form method="POST" action="{{ route('logout') }}" class="text-center mt-4">
                                @csrf
                                <button type="submit" class="btn btn-link text-muted text-decoration-none">{{ __('Logout') }}</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

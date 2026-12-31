<div class="auth-page">
    <x-ui.auth-styles />
    <section class="hero-section" style="min-height: 100vh; display: flex; align-items: center; padding: 100px 0;">
        <span class="auth-orb auth-orb-1" aria-hidden="true"></span>
        <span class="auth-orb auth-orb-2" aria-hidden="true"></span>
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <div class="auth-card">
                        <div class="row g-0">
                            <!-- Left Side - Branding -->
                            <div class="col-lg-5 d-none d-lg-block">
                                <div class="auth-sidebar h-100">
                                    <div class="text-center">
                                        <div class="auth-logo mb-4"><i class="fas fa-store text-white" style="font-size: 3rem;"></i></div>
                                        <h2 class="text-white fw-bold mb-3">{{ __('Welcome Back!') }}</h2>
                                        <p class="text-white-50 mb-4">
                                            {{ __('Sign in to access your BIMS dashboard and manage your business efficiently.') }}
                                        </p>

                                        <div class="mt-5">
                                            <div class="auth-perk d-flex align-items-center mb-3">
                                                <i class="fas fa-check-circle text-info me-3"></i>
                                                <span class="text-white-50">{{ __('Manage bookings') }}</span>
                                            </div>
                                            <div class="auth-perk d-flex align-items-center mb-3">
                                                <i class="fas fa-check-circle text-info me-3"></i>
                                                <span class="text-white-50">{{ __('Track customers') }}</span>
                                            </div>
                                            <div class="auth-perk d-flex align-items-center mb-3">
                                                <i class="fas fa-check-circle text-info me-3"></i>
                                                <span class="text-white-50">{{ __('View reports') }}</span>
                                            </div>
                                            <div class="auth-perk d-flex align-items-center">
                                                <i class="fas fa-check-circle text-info me-3"></i>
                                                <span class="text-white-50">{{ __('Process payments') }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Right Side - Login Form -->
                            <div class="col-lg-7">
                                <div class="p-4 p-lg-5">
                                    <div class="text-center mb-4">
                                        <a href="{{ route('site.home') }}" class="d-inline-flex align-items-center text-decoration-none mb-4">
                                            <i class="fas fa-store text-info me-2 fs-4"></i>
                                            <span class="navbar-brand-text">{{ __('BIMS') }}</span>
                                        </a>
                                        <h3 class="fw-bold mb-2">{{ __('Sign In') }}</h3>
                                        <p class="text-muted">{{ __('Enter your credentials to access your account') }}</p>
                                    </div>

                                    @if (session('success'))
                                        <div class="alert alert-success" role="alert">
                                            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
                                        </div>
                                    @endif

                                    @if (session('error'))
                                        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
                                    @endif

                                    <form wire:submit.prevent="login" class="auth-form" x-data="{ show: false }" @submit="show = false">
                                        <div class="row g-4">
                                        <div class="col-12">
                                            <label for="login-email" class="form-label fw-semibold">{{ __('Email Address') }}</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light border-end-0">
                                                    <i class="fas fa-envelope text-muted"></i>
                                                </span>
                                                <input type="email"
                                                       id="login-email"
                                                       name="email"
                                                       autocomplete="email"
                                                       autofocus
                                                       wire:model.blur="email"
                                                       class="form-control form-control-site border-start-0 ps-0 @error('email') is-invalid @enderror"
                                                       placeholder="{{ __('Enter your email') }}">
                                            </div>
                                            @error('email')
                                                <div class="text-danger small mt-1">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="col-12">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <label for="login-password" class="form-label fw-semibold mb-0">{{ __('Password') }}</label>
                                                <a href="{{ route('password.request') }}" class="text-info text-decoration-none small">{{ __('Forgot password?') }}</a>
                                            </div>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light border-end-0">
                                                    <i class="fas fa-lock text-muted"></i>
                                                </span>
                                                <input type="password"
                                                       :type="show ? 'text' : 'password'"
                                                       id="login-password"
                                                       name="password"
                                                       autocomplete="current-password"
                                                       wire:model.blur="password"
                                                       class="form-control form-control-site border-start-0 ps-0 @error('password') is-invalid @enderror"
                                                       placeholder="{{ __('Enter your password') }}">
                                                <button type="button"
                                                        class="input-group-text auth-eye"
                                                        :class="{ 'is-on': show }"
                                                        @mousedown.prevent
                                                        @click="show = ! show"
                                                        :aria-pressed="show.toString()"
                                                        :title="show ? '{{ __('Hide password') }}' : '{{ __('Show password') }}'"
                                                        aria-label="{{ __('Show password') }}">
                                                    <i class="fas" :class="show ? 'fa-eye-slash' : 'fa-eye'"></i>
                                                </button>
                                            </div>
                                            @error('password')
                                                <div class="text-danger small mt-1">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="col-12">
                                            <div class="form-check d-flex align-items-center">
                                                <input type="checkbox"
                                                       wire:model="remember"
                                                       class="form-check-input"
                                                       id="remember"
                                                       style="cursor: pointer; width: 1.25em; height: 1.25em;">
                                                <label class="form-check-label text-muted ms-2 mb-0" for="remember" style="cursor: pointer;">
                                                    {{ __('Remember me') }}
                                                </label>
                                            </div>
                                        </div>

                                        <div class="col-12">
                                            <button type="submit" class="btn btn-bims btn-lg w-100 auth-submit"
                                                    wire:loading.attr="disabled" wire:target="login">
                                                <span wire:loading.remove wire:target="login">
                                                    <i class="fas fa-sign-in-alt me-2"></i>{{ __('Sign In') }}
                                                </span>
                                                <span wire:loading wire:target="login">
                                                    <i class="fas fa-spinner fa-spin me-2"></i>{{ __('Signing in...') }}
                                                </span>
                                            </button>
                                        </div>

                                        <div class="col-12 text-center">
                                            <p class="text-muted mb-0">
                                                {{ __('Don\'t have an account?') }}
                                                <a href="{{ route('site.register') }}" class="text-info fw-semibold text-decoration-none">
                                                    {{ __('Create one') }}
                                                </a>
                                            </p>
                                        </div>
                                        </div>
                                    </form>

                                    <hr class="my-4">

                                    <div class="text-center">
                                        <p class="text-muted small mb-3">{{ __('Or continue with') }}</p>
                                        <div class="d-flex justify-content-center gap-3">
                                            <a href="#" class="btn btn-outline-secondary px-4">
                                                <i class="fab fa-google"></i>
                                            </a>
                                            <a href="#" class="btn btn-outline-secondary px-4">
                                                <i class="fab fa-facebook-f"></i>
                                            </a>
                                            <a href="#" class="btn btn-outline-secondary px-4">
                                                <i class="fab fa-apple"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="text-center mt-4">
                        <a href="{{ route('site.home') }}" class="text-white-50 text-decoration-none">
                            <i class="fas fa-arrow-left me-2"></i>{{ __('Back to Home') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

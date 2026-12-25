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
                                        <h2 class="text-white fw-bold mb-3">{{ __('Join BIMS Today!') }}</h2>
                                        <p class="text-white-50 mb-4">
                                            {{ __('Create your account and start managing your business like a pro.') }}
                                        </p>

                                        <div class="mt-5">
                                            <div class="auth-perk d-flex align-items-center mb-3">
                                                <i class="fas fa-check-circle text-info me-3"></i>
                                                <span class="text-white-50">{{ __('Free trial available') }}</span>
                                            </div>
                                            <div class="auth-perk d-flex align-items-center mb-3">
                                                <i class="fas fa-check-circle text-info me-3"></i>
                                                <span class="text-white-50">{{ __('No credit card required') }}</span>
                                            </div>
                                            <div class="auth-perk d-flex align-items-center mb-3">
                                                <i class="fas fa-check-circle text-info me-3"></i>
                                                <span class="text-white-50">{{ __('24/7 customer support') }}</span>
                                            </div>
                                            <div class="auth-perk d-flex align-items-center">
                                                <i class="fas fa-check-circle text-info me-3"></i>
                                                <span class="text-white-50">{{ __('Cancel anytime') }}</span>
                                            </div>
                                        </div>

                                        <div class="mt-5 pt-4">
                                            <p class="text-white-50 small mb-2">{{ __('Trusted by') }}</p>
                                            <h3 class="text-info fw-bold">{{ __('500+ Businesses') }}</h3>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Right Side - Register Form -->
                            <div class="col-lg-7">
                                <div class="p-4 p-lg-5">
                                    <div class="text-center mb-4">
                                        <a href="{{ route('site.home') }}" class="d-inline-flex align-items-center text-decoration-none mb-4">
                                            <i class="fas fa-store text-info me-2 fs-4"></i>
                                            <span class="navbar-brand-text">{{ __('BIMS') }}</span>
                                        </a>
                                        <h3 class="fw-bold mb-2">{{ __('Create Account') }}</h3>
                                        <p class="text-muted">{{ __('Fill in your details to get started') }}</p>
                                    </div>

                                    @if (session('success'))
                                        <div class="alert alert-success" role="alert">
                                            {{ session('success') }}
                                        </div>
                                    @endif

                                    <form wire:submit.prevent="register" novalidate class="auth-form"
                                          @submit="show = false"
                                          x-data="{
                                              show: false,
                                              pw: '',
                                              confirmation: '',
                                              get longEnough() { return [...this.pw].length >= 8 },
                                              get hasLetter() { return /\p{L}/u.test(this.pw) },
                                              get hasNumber() { return /\p{N}/u.test(this.pw) },
                                              get matches() { return this.pw === this.confirmation },
                                              get level() {
                                                  if (! this.pw) return 0;
                                                  const met = this.longEnough + this.hasLetter + this.hasNumber;
                                                  if (met < 3) return Math.max(1, met);
                                                  return [...this.pw].length >= 12 || /[^\p{L}\p{N}]/u.test(this.pw) ? 4 : 3;
                                              },
                                              get levelColor() { return ['#e3e8ee', '#dc3545', '#fd7e14', '#0096c7', '#198754'][this.level] },
                                          }">
                                        <div class="row g-3">
                                            <div class="col-12">
                                                <label for="reg-name" class="form-label fw-semibold">{{ __('Full Name') }}</label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-light border-end-0">
                                                        <i class="fas fa-user text-muted"></i>
                                                    </span>
                                                    <input type="text"
                                                           id="reg-name"
                                                           name="name"
                                                           autocomplete="name"
                                                           wire:model.blur="name"
                                                           class="form-control form-control-site border-start-0 ps-0 @error('name') is-invalid @enderror"
                                                           placeholder="{{ __('Enter your full name') }}">
                                                </div>
                                                @error('name')
                                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <div class="col-md-6">
                                                <label for="reg-email" class="form-label fw-semibold">{{ __('Email Address') }}</label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-light border-end-0">
                                                        <i class="fas fa-envelope text-muted"></i>
                                                    </span>
                                                    <input type="email"
                                                           id="reg-email"
                                                           name="email"
                                                           autocomplete="email"
                                                           wire:model.blur="email"
                                                           class="form-control form-control-site border-start-0 ps-0 @error('email') is-invalid @enderror"
                                                           placeholder="{{ __('Enter your email') }}">
                                                </div>
                                                @error('email')
                                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <div class="col-md-6">
                                                <label for="reg-phone" class="form-label fw-semibold">{{ __('Phone Number') }}</label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-light border-end-0">
                                                        <i class="fas fa-phone text-muted"></i>
                                                    </span>
                                                    <input type="tel"
                                                           id="reg-phone"
                                                           name="phone"
                                                           autocomplete="tel"
                                                           wire:model.blur="phone"
                                                           class="form-control form-control-site border-start-0 ps-0 @error('phone') is-invalid @enderror"
                                                           placeholder="{{ __('e.g. +255 700 000 000') }}">
                                                </div>
                                                @error('phone')
                                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <div class="col-md-6">
                                                <label for="reg-password" class="form-label fw-semibold">{{ __('Password') }}</label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-light border-end-0">
                                                        <i class="fas fa-lock text-muted"></i>
                                                    </span>
                                                    <input type="password"
                                                           :type="show ? 'text' : 'password'"
                                                           @input="pw = $event.target.value"
                                                           id="reg-password"
                                                           name="password"
                                                           autocomplete="new-password"
                                                           wire:model.blur="password"
                                                           class="form-control form-control-site border-start-0 ps-0 @error('password') is-invalid @enderror"
                                                           placeholder="{{ __('At least 8 characters') }}">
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

                                            <div class="col-md-6">
                                                <label for="reg-password-confirm" class="form-label fw-semibold">{{ __('Confirm Password') }}</label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-light border-end-0">
                                                        <i class="fas fa-lock text-muted"></i>
                                                    </span>
                                                    <input type="password"
                                                           :type="show ? 'text' : 'password'"
                                                           @input="confirmation = $event.target.value"
                                                           id="reg-password-confirm"
                                                           name="password_confirmation"
                                                           autocomplete="new-password"
                                                           wire:model.blur="password_confirmation"
                                                           class="form-control form-control-site border-start-0 ps-0"
                                                           placeholder="{{ __('Re-enter your password') }}">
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
                                            </div>

                                            <!-- Password strength, shown while typing -->
                                            <div class="col-12 auth-reveal" x-show="pw || confirmation" x-cloak style="display: none;">
                                                <div class="d-flex align-items-center gap-3 mb-2" x-show="pw">
                                                    <div class="auth-meter flex-grow-1" :style="{ '--auth-level': levelColor }" aria-hidden="true">
                                                        <template x-for="step in 4" :key="step"><span :class="{ 'is-on': level >= step }"></span></template>
                                                    </div>
                                                    <strong class="small text-body" aria-live="polite">
                                                        <span x-show="level === 1">{{ __('Weak') }}</span>
                                                        <span x-show="level === 2">{{ __('Fair') }}</span>
                                                        <span x-show="level === 3">{{ __('Good') }}</span>
                                                        <span x-show="level === 4">{{ __('Strong') }}</span>
                                                    </strong>
                                                </div>
                                                <div class="d-flex flex-wrap column-gap-3 row-gap-1 small">
                                                    <span class="auth-rule" :class="{ 'is-ok': longEnough }">
                                                        <i class="fas me-1" :class="longEnough ? 'fa-check-circle' : 'fa-circle'"></i>{{ __('At least 8 characters') }}
                                                    </span>
                                                    <span class="auth-rule" :class="{ 'is-ok': hasLetter }">
                                                        <i class="fas me-1" :class="hasLetter ? 'fa-check-circle' : 'fa-circle'"></i>{{ __('One letter') }}
                                                    </span>
                                                    <span class="auth-rule" :class="{ 'is-ok': hasNumber }">
                                                        <i class="fas me-1" :class="hasNumber ? 'fa-check-circle' : 'fa-circle'"></i>{{ __('One number') }}
                                                    </span>
                                                    <span class="auth-rule" x-show="confirmation" :class="matches ? 'is-ok' : 'is-bad'">
                                                        <i class="fas me-1" :class="matches ? 'fa-check-circle' : 'fa-times-circle'"></i><span x-show="matches">{{ __('Passwords match') }}</span><span x-show="! matches">{{ __('Passwords do not match') }}</span>
                                                    </span>
                                                </div>
                                            </div>

                                            <!-- Register a business toggle -->
                                            <div class="col-12">
                                                <div class="form-check form-switch auth-switch p-3 d-flex align-items-center {{ $registerBusiness ? 'is-on' : '' }}" style="padding-left: 3.5rem !important;">
                                                    <input type="checkbox"
                                                           class="form-check-input mt-0"
                                                           id="registerBusiness"
                                                           role="switch"
                                                           style="cursor: pointer; width: 2.75em; height: 1.5em;"
                                                           wire:model.live="registerBusiness">
                                                    <label class="form-check-label fw-semibold ms-2 mb-0" for="registerBusiness" style="cursor: pointer;">
                                                        <i class="fas fa-store text-info me-1"></i>
                                                        {{ __('I want to register my business') }}
                                                        <small class="d-block text-muted fw-normal">{{ __('Set up a business account and access the owner dashboard.') }}</small>
                                                    </label>
                                                </div>
                                            </div>

                                            @if($registerBusiness)
                                            <div class="col-md-6 auth-reveal" wire:key="reg-business-name">
                                                <label for="reg-business-name" class="form-label fw-semibold">{{ __('Business Name') }}</label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-light border-end-0">
                                                        <i class="fas fa-briefcase text-muted"></i>
                                                    </span>
                                                    <input type="text"
                                                           id="reg-business-name"
                                                           wire:model.blur="business_name"
                                                           class="form-control form-control-site border-start-0 ps-0 @error('business_name') is-invalid @enderror"
                                                           placeholder="{{ __('e.g. Sunrise Hotel') }}">
                                                </div>
                                                @error('business_name')
                                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <div class="col-md-6 auth-reveal" wire:key="reg-business-type">
                                                <label for="reg-business-type" class="form-label fw-semibold">{{ __('Business Type') }}</label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-light border-end-0">
                                                        <i class="fas fa-tags text-muted"></i>
                                                    </span>
                                                    <select id="reg-business-type"
                                                            wire:model="business_type"
                                                            class="form-select form-control-site border-start-0 ps-0 @error('business_type') is-invalid @enderror">
                                                        <option value="">{{ __('Choose business type...') }}</option>
                                                        @foreach($businessTypes as $value => $label)
                                                            <option value="{{ $value }}">{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                @error('business_type')
                                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            @endif

                                            <div class="col-12">
                                                <div class="form-check d-flex align-items-center">
                                                    <input type="checkbox"
                                                           class="form-check-input @error('terms') is-invalid @enderror"
                                                           id="terms"
                                                           style="cursor: pointer; width: 1.25em; height: 1.25em;"
                                                           wire:model="terms">
                                                    <label class="form-check-label text-muted ms-2 mb-0" for="terms" style="cursor: pointer;">
                                                        {{ __('I agree to the') }} <a href="#" class="text-info">{{ __('Terms of Service') }}</a>
                                                        {{ __('and') }} <a href="#" class="text-info">{{ __('Privacy Policy') }}</a>
                                                    </label>
                                                </div>
                                                @error('terms')
                                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <div class="col-12">
                                                <button type="submit"
                                                        class="btn btn-bims btn-lg w-100 auth-submit"
                                                        wire:loading.attr="disabled"
                                                        wire:target="register">
                                                    <span wire:loading.remove wire:target="register">
                                                        <i class="fas fa-user-plus me-2"></i>{{ $registerBusiness ? __('Create Business Account') : __('Create Account') }}
                                                    </span>
                                                    <span wire:loading wire:target="register">
                                                        <i class="fas fa-spinner fa-spin me-2"></i>{{ __('Creating account...') }}
                                                    </span>
                                                </button>
                                            </div>
                                        </div>
                                    </form>

                                    <div class="text-center mt-4">
                                        <p class="text-muted mb-0">
                                            {{ __('Already have an account?') }}
                                            <a href="{{ route('site.login') }}" class="text-info fw-semibold text-decoration-none">
                                                {{ __('Sign in') }}
                                            </a>
                                        </p>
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

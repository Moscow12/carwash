<div>
    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container position-relative">
            <div class="row align-items-center min-vh-100">
                <div class="col-lg-6">
                    <h1 class="hero-title">
                        <x-ui.accent-title :text="__('Business *Information* Management System')" />
                    </h1>
                    <p class="hero-subtitle">
                        {{ __('BIMS brings hotels, restaurants, bars, shops, rentals and carwashes onto one platform. Handle sales, bookings, stock, staff and reports from a single dashboard, whatever business you run.') }}
                    </p>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="{{ route('site.register') }}" class="btn btn-bims btn-lg">
                            <i class="fas fa-rocket me-2"></i>{{ __('Get Started') }}
                        </a>
                        <a href="{{ route('site.services') }}" class="btn btn-outline-bims btn-lg">
                            <i class="fas fa-th-large me-2"></i>{{ __('Explore Modules') }}
                        </a>
                    </div>

                    <!-- Stats -->
                    <div class="row mt-5 pt-4">
                        <div class="col-4">
                            <h3 class="text-info fw-bold mb-0">500+</h3>
                            <p class="text-white-50 small mb-0">{{ __('Happy Clients') }}</p>
                        </div>
                        <div class="col-4">
                            <h3 class="text-info fw-bold mb-0">6+</h3>
                            <p class="text-white-50 small mb-0">{{ __('Industries') }}</p>
                        </div>
                        <div class="col-4">
                            <h3 class="text-info fw-bold mb-0">24/7</h3>
                            <p class="text-white-50 small mb-0">{{ __('Support') }}</p>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6 text-center d-none d-lg-block">
                    <div class="float-animation">
                        <i class="fas fa-store text-info" style="font-size: 15rem; opacity: 0.8;"></i>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="section-padding bg-light">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="section-title"><x-ui.accent-title :text="__('Why Choose *BIMS*?')" /></h2>
                <p class="section-subtitle">{{ __('Shared tools that work the same way across every business you run') }}</p>
            </div>

            <div class="row g-4">
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card h-100">
                        <div class="feature-icon">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <h4 class="fw-bold mb-3">{{ __('Easy Booking') }}</h4>
                        <p class="text-muted mb-0">
                            {{ __('Streamlined booking system that allows customers to schedule appointments with just a few clicks.') }}
                        </p>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6">
                    <div class="feature-card h-100">
                        <div class="feature-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h4 class="fw-bold mb-3">{{ __('Real-time Analytics') }}</h4>
                        <p class="text-muted mb-0">
                            {{ __('Track your business performance with comprehensive dashboards and detailed reports.') }}
                        </p>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6">
                    <div class="feature-card h-100">
                        <div class="feature-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <h4 class="fw-bold mb-3">{{ __('Customer Management') }}</h4>
                        <p class="text-muted mb-0">
                            {{ __('Keep track of customer history, preferences, and build lasting relationships.') }}
                        </p>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6">
                    <div class="feature-card h-100">
                        <div class="feature-icon">
                            <i class="fas fa-credit-card"></i>
                        </div>
                        <h4 class="fw-bold mb-3">{{ __('Payment Processing') }}</h4>
                        <p class="text-muted mb-0">
                            {{ __('Accept multiple payment methods and manage transactions securely and efficiently.') }}
                        </p>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6">
                    <div class="feature-card h-100">
                        <div class="feature-icon">
                            <i class="fas fa-cogs"></i>
                        </div>
                        <h4 class="fw-bold mb-3">{{ __('Multi-Business & Branches') }}</h4>
                        <p class="text-muted mb-0">
                            {{ __('Run several businesses and locations from one account, with roles and permissions per staff member.') }}
                        </p>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6">
                    <div class="feature-card h-100">
                        <div class="feature-icon">
                            <i class="fas fa-mobile-alt"></i>
                        </div>
                        <h4 class="fw-bold mb-3">{{ __('Mobile Responsive') }}</h4>
                        <p class="text-muted mb-0">
                            {{ __('Access your dashboard from anywhere, on any device, with our fully responsive design.') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Industries -->
    <section class="section-padding">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="section-title"><x-ui.accent-title :text="__('Industries We *Power*')" /></h2>
                <p class="section-subtitle">{{ __('Pick the modules for your business type. Add more as you grow') }}</p>
            </div>

            <div class="row g-4">
                <div class="col-lg-4 col-md-6">
                    <div class="service-card h-100">
                        <div class="service-card-img">
                            <i class="fas fa-hotel"></i>
                        </div>
                        <div class="p-4">
                            <h5 class="fw-bold mb-2">{{ __('Hotel & Lodging') }}</h5>
                            <p class="text-muted small mb-0">
                                {{ __('Run front desk, rooms and guest billing from a single screen.') }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6">
                    <div class="service-card h-100">
                        <div class="service-card-img">
                            <i class="fas fa-utensils"></i>
                        </div>
                        <div class="p-4">
                            <h5 class="fw-bold mb-2">{{ __('Restaurant') }}</h5>
                            <p class="text-muted small mb-0">
                                {{ __('Take orders at the table and send them straight to the kitchen.') }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6">
                    <div class="service-card h-100">
                        <div class="service-card-img">
                            <i class="fas fa-cash-register"></i>
                        </div>
                        <div class="p-4">
                            <h5 class="fw-bold mb-2">{{ __('POS & Retail') }}</h5>
                            <p class="text-muted small mb-0">
                                {{ __('Sell fast at the counter with barcode scanning and live stock levels.') }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6">
                    <div class="service-card h-100">
                        <div class="service-card-img">
                            <i class="fas fa-glass-martini-alt"></i>
                        </div>
                        <div class="p-4">
                            <h5 class="fw-bold mb-2">{{ __('Bar & Lounge') }}</h5>
                            <p class="text-muted small mb-0">
                                {{ __('Track open tabs, happy-hour pricing and bottle service.') }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6">
                    <div class="service-card h-100">
                        <div class="service-card-img">
                            <i class="fas fa-building"></i>
                        </div>
                        <div class="p-4">
                            <h5 class="fw-bold mb-2">{{ __('Property Rental') }}</h5>
                            <p class="text-muted small mb-0">
                                {{ __('Manage landlords, units, tenants and rent collection.') }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6">
                    <div class="service-card h-100">
                        <div class="service-card-img">
                            <i class="fas fa-car"></i>
                        </div>
                        <div class="p-4">
                            <h5 class="fw-bold mb-2">{{ __('Carwash') }}</h5>
                            <p class="text-muted small mb-0">
                                {{ __('Schedule washes, assign staff and charge customers in one flow.') }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-center mt-5">
                <a href="{{ route('site.services') }}" class="btn btn-bims btn-lg">
                    {{ __('View All Modules') }} <i class="fas fa-arrow-right ms-2"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- Featured Marketplace -->
    @if($featured->isNotEmpty())
    <section class="section-padding bg-light">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="section-title"><x-ui.accent-title :text="__('Featured on the *Marketplace*')" /></h2>
                <p class="section-subtitle">{{ __('Products, rentals and rooms published by businesses on BIMS') }}</p>
            </div>
            <div class="row g-4">
                @foreach($featured as $card)
                    <div class="col-lg-3 col-md-4 col-sm-6">
                        <x-listing-card :card="$card" />
                    </div>
                @endforeach
            </div>
            <div class="text-center mt-5">
                <a href="{{ route('site.marketplace') }}" class="btn btn-bims btn-lg">
                    {{ __('Browse all listings') }} <i class="fas fa-arrow-right ms-2"></i>
                </a>
            </div>
        </div>
    </section>
    @endif

    <!-- CTA Section -->
    <section class="section-padding" style="background: linear-gradient(135deg, var(--bims-dark) 0%, #16213e 100%);">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8 text-center text-lg-start">
                    <h2 class="text-white fw-bold mb-3">{{ __('Ready to Transform Your Business?') }}</h2>
                    <p class="text-white-50 mb-lg-0">{{ __('Join hundreds of businesses already using BIMS to streamline their operations.') }}</p>
                </div>
                <div class="col-lg-4 text-center text-lg-end">
                    <a href="{{ route('site.register') }}" class="btn btn-bims btn-lg">
                        {{ __('Start Free Trial') }} <i class="fas fa-arrow-right ms-2"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Preview -->
    <section class="section-padding bg-light">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 mb-4 mb-lg-0">
                    <h2 class="section-title"><x-ui.accent-title :text="__('Get in *Touch*')" /></h2>
                    <p class="text-muted mb-4">{{ __('Have questions? We\'re here to help you get started with BIMS.') }}</p>

                    <div class="d-flex align-items-center mb-3">
                        <div class="feature-icon" style="width: 50px; height: 50px; border-radius: 12px;">
                            <i class="fas fa-map-marker-alt" style="font-size: 1.25rem;"></i>
                        </div>
                        <div class="ms-3">
                            <h6 class="fw-bold mb-0">{{ __('Location') }}</h6>
                            <p class="text-muted mb-0">{{ __('Dodoma, Tanzania') }}</p>
                        </div>
                    </div>

                    <div class="d-flex align-items-center mb-3">
                        <div class="feature-icon" style="width: 50px; height: 50px; border-radius: 12px;">
                            <i class="fas fa-phone" style="font-size: 1.25rem;"></i>
                        </div>
                        <div class="ms-3">
                            <h6 class="fw-bold mb-0">{{ __('Phone') }}</h6>
                            <p class="text-muted mb-0">+255 659 811 966</p>
                        </div>
                    </div>

                    <div class="d-flex align-items-center">
                        <div class="feature-icon" style="width: 50px; height: 50px; border-radius: 12px;">
                            <i class="fas fa-envelope" style="font-size: 1.25rem;"></i>
                        </div>
                        <div class="ms-3">
                            <h6 class="fw-bold mb-0">{{ __('Email') }}</h6>
                            <p class="text-muted mb-0">info@techscales.co.tz</p>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="feature-card">
                        <h5 class="fw-bold mb-4">{{ __('Send us a message') }}</h5>
                        <form>
                            <div class="mb-3">
                                <input type="text" class="form-control form-control-site" placeholder="{{ __('Your Name') }}">
                            </div>
                            <div class="mb-3">
                                <input type="email" class="form-control form-control-site" placeholder="{{ __('Your Email') }}">
                            </div>
                            <div class="mb-3">
                                <textarea class="form-control form-control-site" rows="4" placeholder="{{ __('Your Message') }}"></textarea>
                            </div>
                            <a href="{{ route('site.contact') }}" class="btn btn-bims w-100">
                                {{ __('Go to Contact Page') }} <i class="fas fa-arrow-right ms-2"></i>
                            </a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

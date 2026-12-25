@php
    $industries = [
        ['icon' => 'fa-hotel', 'tone' => 'tone-hotel', 'name' => __('Hotel & Lodging'), 'text' => __('Run front desk, rooms and guest billing from a single screen.')],
        ['icon' => 'fa-utensils', 'tone' => 'tone-restaurant', 'name' => __('Restaurant'), 'text' => __('Take orders at the table and send them straight to the kitchen.')],
        ['icon' => 'fa-cash-register', 'tone' => 'tone-retail', 'name' => __('POS & Retail'), 'text' => __('Sell fast at the counter with barcode scanning and live stock levels.')],
        ['icon' => 'fa-glass-martini-alt', 'tone' => 'tone-bar', 'name' => __('Bar & Lounge'), 'text' => __('Track open tabs, happy-hour pricing and bottle service.')],
        ['icon' => 'fa-building', 'tone' => 'tone-rental', 'name' => __('Property Rental'), 'text' => __('Manage landlords, units, tenants and rent collection.')],
        ['icon' => 'fa-car', 'tone' => 'tone-carwash', 'name' => __('Carwash'), 'text' => __('Schedule washes, assign staff and charge customers in one flow.')],
    ];
@endphp
<div class="site-page home-page">
    <x-ui.site-animations />
    <style>
        .home-page .hero-section .row { padding: 110px 0 60px; }
        /* The industries circling BIMS */
        .home-orbit { --size: 480px; --radius: 185px; position: relative; width: var(--size); height: var(--size); margin: 0 auto; animation: home-zoom .9s .2s cubic-bezier(.2, .8, .2, 1) both; }
        .home-orbit::before, .home-orbit::after { content: ''; position: absolute; border-radius: 50%; top: 50%; left: 50%; transform: translate(-50%, -50%); }
        .home-orbit::before { width: calc(var(--radius) * 2); height: calc(var(--radius) * 2); border: 2px dashed rgba(72, 202, 228, .35); }
        .home-orbit::after { width: calc(var(--radius) * 1.25); height: calc(var(--radius) * 1.25); background: radial-gradient(circle, rgba(0, 180, 216, .35), transparent 70%); }
        .home-hub { position: absolute; z-index: 1; top: 50%; left: 50%; width: 140px; height: 140px; margin: -70px 0 0 -70px; border-radius: 40px; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #fff; background: linear-gradient(135deg, #00b4d8, #0077b6); box-shadow: 0 20px 60px rgba(0, 180, 216, .45); animation: site-float 5s ease-in-out infinite; }
        .home-hub i { font-size: 3rem; }
        .home-ring { position: absolute; inset: 0; animation: home-spin 45s linear infinite; }
        .home-planet { position: absolute; top: 50%; left: 50%; width: 110px; height: 100px; margin: -50px 0 0 -55px; transform: rotate(calc(var(--i) * 60deg)) translateY(calc(var(--radius) * -1)) rotate(calc(var(--i) * -60deg)); }
        .home-planet > div { animation: home-spin 45s linear infinite reverse; height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; }
        .home-planet i { width: 64px; height: 64px; border-radius: 20px; display: flex; align-items: center; justify-content: center; font-size: 1.6rem; color: #fff; background: linear-gradient(135deg, var(--from), var(--to)); box-shadow: 0 10px 25px rgba(0, 0, 0, .35); }
        .home-planet span { margin-top: 6px; font-size: .75rem; font-weight: 600; line-height: 1.2; text-align: center; color: #fff; text-shadow: 0 1px 4px rgba(0, 0, 0, .6); }
        .home-orbit:hover .home-ring, .home-orbit:hover .home-planet > div { animation-play-state: paused; }
        @keyframes home-zoom { from { opacity: 0; transform: scale(.8); } to { opacity: 1; transform: none; } }
        @keyframes home-spin { to { transform: rotate(360deg); } }

        @media (max-width: 1199.98px) { .home-orbit { --size: 420px; --radius: 160px; } }
        @media (max-width: 575.98px) {
            .home-orbit { --size: 320px; --radius: 118px; }
            .home-hub { width: 96px; height: 96px; margin: -48px 0 0 -48px; border-radius: 28px; }
            .home-hub i { font-size: 2rem; }
            .home-planet { width: 90px; margin-left: -45px; }
            .home-planet i { width: 50px; height: 50px; border-radius: 16px; font-size: 1.25rem; }
            .home-planet span { font-size: .7rem; }
        }
    </style>

    <!-- Hero Section -->
    <section class="hero-section">
        <x-ui.site-orbs />
        <div class="container position-relative">
            <div class="row align-items-center min-vh-100 gy-5">
                <div class="col-lg-6 site-intro">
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
                            <h3 class="text-info fw-bold mb-0" data-count>500+</h3>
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

                <div class="col-lg-6">
                    <div class="home-orbit">
                        <div class="home-hub">
                            <i class="fas fa-store"></i>
                            <strong class="mt-1">{{ __('BIMS') }}</strong>
                        </div>
                        <div class="home-ring">
                            @foreach($industries as $industry)
                                <div class="home-planet {{ $industry['tone'] }}" style="--i: {{ $loop->index }};">
                                    <div><i class="fas {{ $industry['icon'] }}"></i><span>{{ $industry['name'] }}</span></div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="section-padding bg-light">
        <div class="container">
            <div class="text-center mb-5" data-reveal>
                <h2 class="section-title"><x-ui.accent-title :text="__('Why Choose *BIMS*?')" /></h2>
                <p class="section-subtitle">{{ __('Shared tools that work the same way across every business you run') }}</p>
            </div>

            <div class="row g-4">
                <div class="col-lg-4 col-md-6" data-reveal>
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

                <div class="col-lg-4 col-md-6" data-reveal>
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

                <div class="col-lg-4 col-md-6" data-reveal>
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

                <div class="col-lg-4 col-md-6" data-reveal>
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

                <div class="col-lg-4 col-md-6" data-reveal>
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

                <div class="col-lg-4 col-md-6" data-reveal>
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
            <div class="text-center mb-5" data-reveal>
                <h2 class="section-title"><x-ui.accent-title :text="__('Industries We *Power*')" /></h2>
                <p class="section-subtitle">{{ __('Pick the modules for your business type. Add more as you grow') }}</p>
            </div>

            <div class="row g-4">
                @foreach($industries as $industry)
                    <div class="col-lg-4 col-md-6" data-reveal>
                        <div class="service-card h-100 {{ $industry['tone'] }}">
                            <div class="service-card-img">
                                <i class="fas {{ $industry['icon'] }}"></i>
                            </div>
                            <div class="p-4">
                                <h5 class="fw-bold mb-2">{{ $industry['name'] }}</h5>
                                <p class="text-muted small mb-0">{{ $industry['text'] }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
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
            <div class="text-center mb-5" data-reveal>
                <h2 class="section-title"><x-ui.accent-title :text="__('Featured on the *Marketplace*')" /></h2>
                <p class="section-subtitle">{{ __('Products, rentals and rooms published by businesses on BIMS') }}</p>
            </div>
            <div class="row g-4">
                @foreach($featured as $card)
                    <div class="col-lg-3 col-md-4 col-sm-6" data-reveal>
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
    <section class="section-padding site-cta">
        <x-ui.site-orbs />
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8 text-center text-lg-start" data-reveal>
                    <h2 class="text-white fw-bold mb-3">{{ __('Ready to Transform Your Business?') }}</h2>
                    <p class="text-white-50 mb-lg-0">{{ __('Join hundreds of businesses already using BIMS to streamline their operations.') }}</p>
                </div>
                <div class="col-lg-4 text-center text-lg-end" data-reveal>
                    <a href="{{ route('site.register') }}" class="btn btn-bims btn-lg site-pulse">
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
                <div class="col-lg-6 mb-4 mb-lg-0" data-reveal>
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

                <div class="col-lg-6" data-reveal>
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

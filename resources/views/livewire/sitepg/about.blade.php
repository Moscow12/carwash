<div class="site-page about-page">
    <x-ui.site-animations />

    <!-- Page Header -->
    <section class="hero-section" style="min-height: 50vh;">
        <x-ui.site-orbs :icons="['fa-lightbulb', 'fa-handshake', 'fa-heart', 'fa-chart-line']" />
        <div class="container position-relative">
            <div class="row align-items-center" style="min-height: 50vh;">
                <div class="col-lg-8 mx-auto text-center site-intro">
                    <h1 class="hero-title"><x-ui.accent-title :text="__('About *BIMS*')" /></h1>
                    <p class="hero-subtitle">
                        {{ __('The story behind the business information management system built for African SMEs') }}
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- About Content -->
    <section class="section-padding">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6" data-reveal>
                    <div class="position-relative">
                        <div class="feature-card p-5 text-center">
                            <i class="fas fa-store text-info float-animation" style="font-size: 10rem; opacity: 0.8;"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6" data-reveal>
                    <h2 class="section-title mb-4"><x-ui.accent-title :text="__('Our *Story*')" /></h2>
                    <p class="text-muted mb-4">
                        {{ __('BIMS (Business Information Management System) was developed by') }} <strong>{{ __('TechScales Company Limited') }}</strong>, {{ __('a leading technology solutions provider based in Dodoma, Tanzania.') }}
                    </p>
                    <p class="text-muted mb-4">
                        {{ __('BIMS started as a carwash management tool and grew into a platform for hotels, restaurants, bars, shops and rental properties. Our mission is to give every business innovative, user-friendly software that helps it streamline their operations, improve customer satisfaction, and increase profitability.') }}
                    </p>
                    <p class="text-muted mb-4">
                        {{ __('Each industry module is built around how that business really works, while sales, stock, staff, payments and reports stay shared across them, so owners with several businesses manage everything in one place.') }}
                    </p>

                    <div class="row g-4 mt-4">
                        <div class="col-6" data-reveal>
                            <div class="d-flex align-items-center">
                                <div class="feature-icon" style="width: 50px; height: 50px; border-radius: 12px;">
                                    <i class="fas fa-check" style="font-size: 1.25rem;"></i>
                                </div>
                                <span class="ms-3 fw-semibold">{{ __('Reliable') }}</span>
                            </div>
                        </div>
                        <div class="col-6" data-reveal>
                            <div class="d-flex align-items-center">
                                <div class="feature-icon" style="width: 50px; height: 50px; border-radius: 12px;">
                                    <i class="fas fa-check" style="font-size: 1.25rem;"></i>
                                </div>
                                <span class="ms-3 fw-semibold">{{ __('Efficient') }}</span>
                            </div>
                        </div>
                        <div class="col-6" data-reveal>
                            <div class="d-flex align-items-center">
                                <div class="feature-icon" style="width: 50px; height: 50px; border-radius: 12px;">
                                    <i class="fas fa-check" style="font-size: 1.25rem;"></i>
                                </div>
                                <span class="ms-3 fw-semibold">{{ __('User-Friendly') }}</span>
                            </div>
                        </div>
                        <div class="col-6" data-reveal>
                            <div class="d-flex align-items-center">
                                <div class="feature-icon" style="width: 50px; height: 50px; border-radius: 12px;">
                                    <i class="fas fa-check" style="font-size: 1.25rem;"></i>
                                </div>
                                <span class="ms-3 fw-semibold">{{ __('Scalable') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Mission & Vision -->
    <section class="section-padding bg-light">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-6" data-reveal>
                    <div class="feature-card h-100">
                        <div class="feature-icon mb-4">
                            <i class="fas fa-bullseye"></i>
                        </div>
                        <h3 class="fw-bold mb-3">{{ __('Our Mission') }}</h3>
                        <p class="text-muted mb-0">
                            {{ __('To empower businesses of every kind with cutting-edge technology solutions that simplify operations, enhance customer experience, and drive sustainable growth. We are committed to delivering innovative software that makes managing any business effortless and profitable.') }}
                        </p>
                    </div>
                </div>
                <div class="col-lg-6" data-reveal>
                    <div class="feature-card h-100">
                        <div class="feature-icon mb-4">
                            <i class="fas fa-eye"></i>
                        </div>
                        <h3 class="fw-bold mb-3">{{ __('Our Vision') }}</h3>
                        <p class="text-muted mb-0">
                            {{ __('To become the leading business management software provider in Africa and beyond, recognized for our commitment to innovation, customer success, and technological excellence. We envision a future where every business operates at peak efficiency through our solutions.') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="section-padding">
        <div class="container">
            <div class="text-center mb-5" data-reveal>
                <h2 class="section-title"><x-ui.accent-title :text="__('BIMS by the *Numbers*')" /></h2>
                <p class="section-subtitle">{{ __('Our growing impact across industries') }}</p>
            </div>

            <div class="row g-4">
                <div class="col-lg-3 col-md-6" data-reveal>
                    <div class="stat-item feature-card">
                        <div class="stat-number" data-count>500+</div>
                        <div class="stat-label">{{ __('Happy Clients') }}</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6" data-reveal>
                    <div class="stat-item feature-card">
                        <div class="stat-number" data-count>6+</div>
                        <div class="stat-label">{{ __('Industries Served') }}</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6" data-reveal>
                    <div class="stat-item feature-card">
                        <div class="stat-number" data-count>50+</div>
                        <div class="stat-label">{{ __('Features') }}</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6" data-reveal>
                    <div class="stat-item feature-card">
                        <div class="stat-number" data-count>99%</div>
                        <div class="stat-label">{{ __('Uptime') }}</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Company Info -->
    <section class="section-padding site-cta">
        <x-ui.site-orbs />
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 text-white mb-4 mb-lg-0" data-reveal>
                    <h2 class="fw-bold mb-4">{{ __('TechScales Company Limited') }}</h2>
                    <p class="text-white-50 mb-4">
                        {{ __('A leading technology solutions provider dedicated to creating innovative software that transforms businesses. Based in Dodoma, Tanzania, we serve clients across East Africa and beyond.') }}
                    </p>

                    <div class="d-flex align-items-center mb-3">
                        <i class="fas fa-map-marker-alt text-info me-3 fs-5"></i>
                        <span class="text-white-50">{{ __('Dodoma, Tanzania') }}</span>
                    </div>
                    <div class="d-flex align-items-center mb-3">
                        <i class="fas fa-phone text-info me-3 fs-5"></i>
                        <span class="text-white-50">+255 659 811 966</span>
                    </div>
                    <div class="d-flex align-items-center">
                        <i class="fas fa-envelope text-info me-3 fs-5"></i>
                        <span class="text-white-50">info@techscales.co.tz</span>
                    </div>
                </div>
                <div class="col-lg-6 text-center" data-reveal>
                    <div class="feature-card bg-white bg-opacity-10 border-0 p-5">
                        <i class="fas fa-building text-info" style="font-size: 6rem; opacity: 0.8;"></i>
                        <h4 class="text-white mt-4 fw-bold">{{ __('TechScales') }}</h4>
                        <p class="text-white-50 mb-0">{{ __('Technology Solutions Provider') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Team Values -->
    <section class="section-padding bg-light">
        <div class="container">
            <div class="text-center mb-5" data-reveal>
                <h2 class="section-title"><x-ui.accent-title :text="__('Our Core *Values*')" /></h2>
                <p class="section-subtitle">{{ __('The principles that guide everything we do') }}</p>
            </div>

            <div class="row g-4">
                <div class="col-lg-4 col-md-6" data-reveal>
                    <div class="feature-card h-100 text-center">
                        <div class="feature-icon mx-auto">
                            <i class="fas fa-handshake"></i>
                        </div>
                        <h4 class="fw-bold mb-3">{{ __('Integrity') }}</h4>
                        <p class="text-muted mb-0">
                            {{ __('We operate with honesty and transparency in all our business dealings.') }}
                        </p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6" data-reveal>
                    <div class="feature-card h-100 text-center">
                        <div class="feature-icon mx-auto">
                            <i class="fas fa-lightbulb"></i>
                        </div>
                        <h4 class="fw-bold mb-3">{{ __('Innovation') }}</h4>
                        <p class="text-muted mb-0">
                            {{ __('We constantly seek new ways to improve and deliver cutting-edge solutions.') }}
                        </p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6" data-reveal>
                    <div class="feature-card h-100 text-center">
                        <div class="feature-icon mx-auto">
                            <i class="fas fa-heart"></i>
                        </div>
                        <h4 class="fw-bold mb-3">{{ __('Customer Focus') }}</h4>
                        <p class="text-muted mb-0">
                            {{ __('Our customers\' success is our success. We go above and beyond to serve.') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA -->
    <section class="section-padding">
        <div class="container">
            <div class="feature-card site-cta text-center p-5" data-reveal>
                <h2 class="text-white fw-bold mb-3">{{ __('Ready to Get Started?') }}</h2>
                <p class="text-white-50 mb-4">{{ __('Join hundreds of businesses already using BIMS') }}</p>
                <div class="d-flex justify-content-center gap-3 flex-wrap">
                    <a href="{{ route('site.register') }}" class="btn btn-bims btn-lg site-pulse">
                        {{ __('Start Free Trial') }} <i class="fas fa-arrow-right ms-2"></i>
                    </a>
                    <a href="{{ route('site.marketplace') }}" class="btn btn-outline-light btn-lg">
                        {{ __('Visit the Marketplace') }}
                    </a>
                    <a href="{{ route('site.contact') }}" class="btn btn-outline-light btn-lg">
                        {{ __('Contact Us') }}
                    </a>
                </div>
            </div>
        </div>
    </section>
</div>

<div class="site-page services-page">
    <x-ui.site-animations />
    <style>
        /* The steps light up in turn, 1 to 4 */
        .services-step { animation: services-step 6s ease-in-out infinite; }
        [data-reveal]:nth-child(2) .services-step { animation-delay: 1.5s; }
        [data-reveal]:nth-child(3) .services-step { animation-delay: 3s; }
        [data-reveal]:nth-child(4) .services-step { animation-delay: 4.5s; }
        @keyframes services-step { 0%, 25%, 100% { box-shadow: 0 0 0 0 rgba(0, 180, 216, 0); scale: 1; } 12% { box-shadow: 0 0 0 12px rgba(0, 180, 216, .2); scale: 1.08; } }
    </style>

    <!-- Page Header -->
    <section class="hero-section" style="min-height: 50vh;">
        <x-ui.site-orbs :icons="['fa-hotel', 'fa-utensils', 'fa-cash-register', 'fa-car']" />
        <div class="container position-relative">
            <div class="row align-items-center" style="min-height: 50vh;">
                <div class="col-lg-8 mx-auto text-center site-intro">
                    <h1 class="hero-title"><x-ui.accent-title :text="__('Our *Services*')" /></h1>
                    <p class="hero-subtitle">
                        {{ __('One platform, many industries. Turn on the modules your business needs') }}
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Business Modules -->
    <section class="section-padding">
        <div class="container">
            <div class="text-center mb-5" data-reveal>
                <h2 class="section-title"><x-ui.accent-title :text="__('Business *Modules*')" /></h2>
                <p class="section-subtitle">{{ __('Each module is built for how that industry actually works') }}</p>
            </div>

            <div class="row g-4">
                <div class="col-lg-4 col-md-6" data-reveal>
                    <div class="service-card h-100 tone-hotel">
                        <div class="service-card-img">
                            <i class="fas fa-hotel"></i>
                        </div>
                        <div class="p-4">
                            <h4 class="fw-bold mb-3">{{ __('Hotel & Lodging') }}</h4>
                            <p class="text-muted mb-3">
                                {{ __('Run front desk, rooms and guest billing from a single screen.') }}
                            </p>
                            <ul class="list-unstyled mb-0">
                                <li class="mb-2"><i class="fas fa-check text-info me-2"></i>{{ __('Reservations & room allocation') }}</li>
                                <li class="mb-2"><i class="fas fa-check text-info me-2"></i>{{ __('Guest folios & invoicing') }}</li>
                                <li class="mb-2"><i class="fas fa-check text-info me-2"></i>{{ __('Housekeeping & maintenance') }}</li>
                                <li class="mb-2"><i class="fas fa-check text-info me-2"></i>{{ __('Night audit & laundry') }}</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6" data-reveal>
                    <div class="service-card h-100 tone-restaurant">
                        <div class="service-card-img">
                            <i class="fas fa-utensils"></i>
                        </div>
                        <div class="p-4">
                            <h4 class="fw-bold mb-3">{{ __('Restaurant') }}</h4>
                            <p class="text-muted mb-3">
                                {{ __('Take orders at the table and send them straight to the kitchen.') }}
                            </p>
                            <ul class="list-unstyled mb-0">
                                <li class="mb-2"><i class="fas fa-check text-info me-2"></i>{{ __('Menu, variants & modifiers') }}</li>
                                <li class="mb-2"><i class="fas fa-check text-info me-2"></i>{{ __('Kitchen tickets & printer stations') }}</li>
                                <li class="mb-2"><i class="fas fa-check text-info me-2"></i>{{ __('Table reservations & waiters') }}</li>
                                <li class="mb-2"><i class="fas fa-check text-info me-2"></i>{{ __('Recipes & ingredient costing') }}</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6" data-reveal>
                    <div class="service-card h-100 tone-retail">
                        <div class="service-card-img">
                            <i class="fas fa-cash-register"></i>
                        </div>
                        <div class="p-4">
                            <h4 class="fw-bold mb-3">{{ __('POS & Retail') }}</h4>
                            <p class="text-muted mb-3">
                                {{ __('Sell fast at the counter with barcode scanning and live stock levels.') }}
                            </p>
                            <ul class="list-unstyled mb-0">
                                <li class="mb-2"><i class="fas fa-check text-info me-2"></i>{{ __('Barcode point of sale') }}</li>
                                <li class="mb-2"><i class="fas fa-check text-info me-2"></i>{{ __('Stock, transfers & stocktaking') }}</li>
                                <li class="mb-2"><i class="fas fa-check text-info me-2"></i>{{ __('Purchases & suppliers') }}</li>
                                <li class="mb-2"><i class="fas fa-check text-info me-2"></i>{{ __('Printable receipts') }}</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6" data-reveal>
                    <div class="service-card h-100 tone-bar">
                        <div class="service-card-img">
                            <i class="fas fa-glass-martini-alt"></i>
                        </div>
                        <div class="p-4">
                            <h4 class="fw-bold mb-3">{{ __('Bar & Lounge') }}</h4>
                            <p class="text-muted mb-3">
                                {{ __('Track open tabs, happy-hour pricing and bottle service.') }}
                            </p>
                            <ul class="list-unstyled mb-0">
                                <li class="mb-2"><i class="fas fa-check text-info me-2"></i>{{ __('Open tabs per customer') }}</li>
                                <li class="mb-2"><i class="fas fa-check text-info me-2"></i>{{ __('Happy-hour price rules') }}</li>
                                <li class="mb-2"><i class="fas fa-check text-info me-2"></i>{{ __('Bottle service') }}</li>
                                <li class="mb-2"><i class="fas fa-check text-info me-2"></i>{{ __('Void logs & shift control') }}</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6" data-reveal>
                    <div class="service-card h-100 tone-rental">
                        <div class="service-card-img">
                            <i class="fas fa-building"></i>
                        </div>
                        <div class="p-4">
                            <h4 class="fw-bold mb-3">{{ __('Property Rental') }}</h4>
                            <p class="text-muted mb-3">
                                {{ __('Manage landlords, units, tenants and rent collection.') }}
                            </p>
                            <ul class="list-unstyled mb-0">
                                <li class="mb-2"><i class="fas fa-check text-info me-2"></i>{{ __('Units, features & photos') }}</li>
                                <li class="mb-2"><i class="fas fa-check text-info me-2"></i>{{ __('Tenancy agreements') }}</li>
                                <li class="mb-2"><i class="fas fa-check text-info me-2"></i>{{ __('Rent & utility billing') }}</li>
                                <li class="mb-2"><i class="fas fa-check text-info me-2"></i>{{ __('Maintenance requests') }}</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6" data-reveal>
                    <div class="service-card h-100 tone-carwash">
                        <div class="service-card-img">
                            <i class="fas fa-car"></i>
                        </div>
                        <div class="p-4">
                            <h4 class="fw-bold mb-3">{{ __('Carwash') }}</h4>
                            <p class="text-muted mb-3">
                                {{ __('Schedule washes, assign staff and charge customers in one flow.') }}
                            </p>
                            <ul class="list-unstyled mb-0">
                                <li class="mb-2"><i class="fas fa-check text-info me-2"></i>{{ __('Online bookings') }}</li>
                                <li class="mb-2"><i class="fas fa-check text-info me-2"></i>{{ __('Service packages & pricing') }}</li>
                                <li class="mb-2"><i class="fas fa-check text-info me-2"></i>{{ __('Staff & shift schedules') }}</li>
                                <li class="mb-2"><i class="fas fa-check text-info me-2"></i>{{ __('Customer history') }}</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- BIMS Features -->
    <section class="section-padding bg-light">
        <div class="container">
            <div class="text-center mb-5" data-reveal>
                <h2 class="section-title"><x-ui.accent-title :text="__('BIMS *Features*')" /></h2>
                <p class="section-subtitle">{{ __('Shared tools included with every module') }}</p>
            </div>

            <div class="row g-4">
                <div class="col-lg-3 col-md-6" data-reveal>
                    <div class="feature-card h-100 text-center">
                        <div class="feature-icon mx-auto">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                        <h5 class="fw-bold mb-3">{{ __('Booking System') }}</h5>
                        <p class="text-muted mb-0 small">
                            {{ __('Bookings and reservations for rooms, tables and services') }}
                        </p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6" data-reveal>
                    <div class="feature-card h-100 text-center">
                        <div class="feature-icon mx-auto">
                            <i class="fas fa-receipt"></i>
                        </div>
                        <h5 class="fw-bold mb-3">{{ __('Invoicing') }}</h5>
                        <p class="text-muted mb-0 small">
                            {{ __('Automated invoicing and receipt generation') }}
                        </p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6" data-reveal>
                    <div class="feature-card h-100 text-center">
                        <div class="feature-icon mx-auto">
                            <i class="fas fa-users"></i>
                        </div>
                        <h5 class="fw-bold mb-3">{{ __('CRM') }}</h5>
                        <p class="text-muted mb-0 small">
                            {{ __('Customer relationship management and history tracking') }}
                        </p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6" data-reveal>
                    <div class="feature-card h-100 text-center">
                        <div class="feature-icon mx-auto">
                            <i class="fas fa-chart-bar"></i>
                        </div>
                        <h5 class="fw-bold mb-3">{{ __('Reports') }}</h5>
                        <p class="text-muted mb-0 small">
                            {{ __('Comprehensive analytics and business reports') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Published Services from the Marketplace -->
    @if($publishedServices->isNotEmpty())
    <section class="section-padding">
        <div class="container">
            <div class="text-center mb-5" data-reveal>
                <h2 class="section-title"><x-ui.accent-title :text="__('Services on the *Marketplace*')" /></h2>
                <p class="section-subtitle">{{ __('Bookable services published by businesses on BIMS') }}</p>
            </div>
            <div class="row g-4">
                @foreach($publishedServices as $card)
                    <div class="col-lg-3 col-md-4 col-sm-6" data-reveal>
                        <x-listing-card :card="$card" />
                    </div>
                @endforeach
            </div>
            <div class="text-center mt-5">
                <a href="{{ route('site.marketplace') }}" class="btn btn-outline-bims btn-lg">
                    {{ __('Explore the Marketplace') }} <i class="fas fa-arrow-right ms-2"></i>
                </a>
            </div>
        </div>
    </section>
    @endif

    <!-- Process -->
    <section class="section-padding bg-light">
        <div class="container">
            <div class="text-center mb-5" data-reveal>
                <h2 class="section-title"><x-ui.accent-title :text="__('How It *Works*')" /></h2>
                <p class="section-subtitle">{{ __('Simple steps to get your car cleaned') }}</p>
            </div>

            <div class="row g-4">
                <div class="col-lg-3 col-md-6" data-reveal>
                    <div class="text-center">
                        <div class="feature-icon services-step mx-auto mb-4" style="width: 100px; height: 100px; border-radius: 50%;">
                            <span class="fs-3 fw-bold text-white">1</span>
                        </div>
                        <h5 class="fw-bold mb-3">{{ __('Book Online') }}</h5>
                        <p class="text-muted">{{ __('Choose your service and book a convenient time slot') }}</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6" data-reveal>
                    <div class="text-center">
                        <div class="feature-icon services-step mx-auto mb-4" style="width: 100px; height: 100px; border-radius: 50%;">
                            <span class="fs-3 fw-bold text-white">2</span>
                        </div>
                        <h5 class="fw-bold mb-3">{{ __('Drop Your Car') }}</h5>
                        <p class="text-muted">{{ __('Bring your car to our location at the scheduled time') }}</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6" data-reveal>
                    <div class="text-center">
                        <div class="feature-icon services-step mx-auto mb-4" style="width: 100px; height: 100px; border-radius: 50%;">
                            <span class="fs-3 fw-bold text-white">3</span>
                        </div>
                        <h5 class="fw-bold mb-3">{{ __('We Clean') }}</h5>
                        <p class="text-muted">{{ __('Our professionals handle your car with expert care') }}</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6" data-reveal>
                    <div class="text-center">
                        <div class="feature-icon services-step mx-auto mb-4" style="width: 100px; height: 100px; border-radius: 50%;">
                            <span class="fs-3 fw-bold text-white">4</span>
                        </div>
                        <h5 class="fw-bold mb-3">{{ __('Pick Up') }}</h5>
                        <p class="text-muted">{{ __('Collect your sparkling clean car and pay') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA -->
    <section class="section-padding site-cta">
        <x-ui.site-orbs />
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8 text-center text-lg-start text-white" data-reveal>
                    <h2 class="fw-bold mb-3">{{ __('Ready to Run Your Business on BIMS?') }}</h2>
                    <p class="text-white-50 mb-lg-0">{{ __('Create your business account and switch on the modules you need') }}</p>
                </div>
                <div class="col-lg-4 text-center text-lg-end" data-reveal>
                    <a href="{{ route('site.register') }}" class="btn btn-bims btn-lg site-pulse">
                        {{ __('Get Started') }} <i class="fas fa-arrow-right ms-2"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>
</div>

@php
    // Modules this owner/staff can access (admin sees all). Computed once for the sidebar.
    $moduleKeys = auth()->check() ? auth()->user()->accessibleModuleKeys() : collect();

    // Hide links the user's role can't open (uses each route's own can: middleware); owners see everything.
    $canSee = fn (string $route) => auth()->check() && auth()->user()->canAccessRoute($route);
    $canSeeAny = fn (array $routes) => collect($routes)->contains(fn ($route) => $canSee($route));

    // A link: label, route name, icon, and the routeIs() pattern that marks it active (defaults to the route itself)
    $link = fn (string $label, string $route, string $icon, ?string $active = null) => compact('label', 'route', 'icon') + ['active' => $active ?? $route];


    $hasPharmacy = auth()->check() && auth()->user()->assignedBusinesses()->where('type', 'pharmacy')->exists();

    /*
     * The sidebar, top to bottom, grouped by what people do:
     * sell → run the business (industry modules) → products & stock → people → money → settings.
     * Each group: ['label', 'icon', 'module' (optional), 'sections' => [title|null => [links]]].
     */
    $menu = [
        [
            'heading' => null,
            'entries' => [
                $link(__('Dashboard'), 'owner.dashboard', 'ti-dashboard'),
            ],
        ],
        [
            'heading' => __('Sell'),
            'entries' => [
                [
                    'label' => __('POS & Sales'), 'icon' => 'ti-shopping-cart', 'module' => 'pos',
                    'sections' => [
                        null => [
                            $link(__('POS Screen'), 'owner.posscreen', 'ti-shopping-cart'),
                            $link(__('All Sales'), 'owner.sales', 'ti-receipt'),
                            $link(__('Sales Dashboard'), 'owner.sales.dashboard', 'ti-chart-bar'),
                        ],
                    ],
                ],
            ],
        ],
        [
            'heading' => __('Operations'),
            'entries' => [
                [
                    'label' => __('Hotel'), 'icon' => 'ti-bed', 'module' => 'hotel',
                    'sections' => [
                        __('Front Desk') => [
                            $link(__('Front Desk'), 'owner.hotel.frontdesk', 'ti-dashboard'),
                            $link(__('Reservations'), 'owner.hotel.reservations', 'ti-calendar-event'),
                            $link(__('Check-In'), 'owner.hotel.checkin', 'ti-login'),
                            $link(__('Check-Out'), 'owner.hotel.checkout', 'ti-logout'),
                            $link(__('Room Status'), 'owner.hotel.room-status', 'ti-door'),
                        ],
                        __('Guests') => [
                            $link(__('Guests'), 'owner.hotel.guests', 'ti-users'),
                            $link(__('Guest Documents'), 'owner.hotel.guest-documents', 'ti-file-text'),
                            $link(__('Communication'), 'owner.hotel.communication-log', 'ti-mail'),
                            $link(__('Amenity Requests'), 'owner.hotel.amenity-requests', 'ti-briefcase'),
                            $link(__('Wake-up Calls'), 'owner.hotel.wakeup-calls', 'ti-alarm'),
                            $link(__('Laundry Orders'), 'owner.hotel.laundry-orders', 'ti-wash'),
                        ],
                        __('Housekeeping & Maintenance') => [
                            $link(__('Housekeeping Tasks'), 'owner.hotel.housekeeping.tasks', 'ti-checkbox'),
                            $link(__('Housekeeping Status'), 'owner.hotel.housekeeping.status', 'ti-vacuum-cleaner'),
                            $link(__('Lost & Found'), 'owner.hotel.lost-found', 'ti-search'),
                            $link(__('Maintenance Requests'), 'owner.hotel.maintenance.requests', 'ti-tool'),
                            $link(__('Preventive Maintenance'), 'owner.hotel.maintenance.preventive', 'ti-calendar-check'),
                        ],
                        __('Food & Beverage') => [
                            $link(__('POS Outlets'), 'owner.hotel.pos-outlets', 'ti-building-store'),
                            $link(__('Orders'), 'owner.hotel.pos-orders', 'ti-receipt-2'),
                            $link(__('Tables'), 'owner.hotel.tables', 'ti-armchair'),
                            $link(__('Sessions'), 'owner.hotel.pos-sessions', 'ti-clock'),
                        ],
                        __('Billing') => [
                            $link(__('Folios'), 'owner.hotel.folios', 'ti-file-invoice'),
                            $link(__('Invoices'), 'owner.hotel.invoices', 'ti-receipt'),
                            $link(__('Payments'), 'owner.hotel.payments', 'ti-cash'),
                            $link(__('Night Audit'), 'owner.hotel.night-audit', 'ti-moon'),
                        ],
                        __('Rooms & Setup') => [
                            $link(__('My Hotels'), 'owner.hotels', 'ti-building'),
                            $link(__('Rooms'), 'owner.hotel.rooms', 'ti-door'),
                            $link(__('Room Types'), 'owner.hotel.room-types', 'ti-tag'),
                            $link(__('Rate Plans'), 'owner.hotel.rate-plans', 'ti-currency-dollar'),
                            $link(__('Availability'), 'owner.hotel.availability', 'ti-calendar-stats'),
                            $link(__('Tax Config'), 'owner.hotel.tax-config', 'ti-percentage'),
                            $link(__('Booking Sources'), 'owner.hotel.booking-sources', 'ti-source'),
                            $link(__('Channel Mapping'), 'owner.hotel.channel-mapping', 'ti-map-pin'),
                        ],
                        __('Hotel Reports') => [
                            $link(__('Occupancy'), 'owner.hotel.reports.occupancy', 'ti-chart-bar'),
                            $link(__('Revenue'), 'owner.hotel.reports.revenue', 'ti-chart-line'),
                            $link(__('Reservations Report'), 'owner.hotel.reports.reservations', 'ti-calendar-stats'),
                            $link(__('Housekeeping Report'), 'owner.hotel.reports.housekeeping', 'ti-report'),
                            $link(__('Guest History'), 'owner.hotel.reports.guest-history', 'ti-history'),
                        ],
                    ],
                ],
                [
                    'label' => __('Restaurant'), 'icon' => 'ti-tools-kitchen-2', 'module' => 'restaurant',
                    'sections' => [
                        null => [
                            $link(__('Dashboard'), 'owner.restaurant.dashboard', 'ti-dashboard'),
                            $link(__('Restaurant POS'), 'owner.restaurant.pos', 'ti-cash-register'),
                            $link(__('Kitchen Screen'), 'owner.restaurant.kitchenscreen', 'ti-chef-hat'),
                            $link(__('Table Reservations'), 'owner.restaurant.reservations', 'ti-calendar-event'),
                        ],
                        __('Setup') => [
                            $link(__('Menu Recipes'), 'owner.restaurant.recipes', 'ti-notebook'),
                            $link(__('Waiters'), 'owner.restaurant.waiters', 'ti-users'),
                            $link(__('Restaurant Settings'), 'owner.restaurant.settings', 'ti-settings'),
                        ],
                    ],
                ],
                [
                    'label' => __('Bar'), 'icon' => 'ti-glass-full', 'module' => 'bar',
                    'sections' => [
                        null => [
                            $link(__('Dashboard'), 'owner.bar.dashboard', 'ti-dashboard'),
                            $link(__('Bar POS'), 'owner.bar.pos', 'ti-beer'),
                            $link(__('Bar Tabs'), 'owner.bar.tabs', 'ti-receipt'),
                        ],
                        __('Setup') => [
                            $link(__('Menu Items'), 'owner.bar.menu', 'ti-menu-2'),
                            $link(__('Bar Stock'), 'owner.bar.stock', 'ti-package'),
                        ],
                        __('Insights') => [
                            $link(__('Bar Reports'), 'owner.bar.reports', 'ti-chart-bar'),
                        ],
                    ],
                ],
                [
                    'label' => __('Rentals'), 'icon' => 'ti-building-community', 'module' => 'rental', 'active' => 'owner.rental*',
                    'sections' => [
                        null => [
                            $link(__('Step-by-Step Guide'), 'owner.rental.guide', 'ti-list-numbers'),
                            $link(__('Dashboard'), 'owner.rental.dashboard', 'ti-dashboard'),
                        ],
                        // Same numbers as the guide (App\Support\RentalSetup)
                        __('Steps in order') => [
                            $link('1. '.__('Landlords'), 'owner.rental.landlords', 'ti-users'),
                            $link('2. '.__('Properties'), 'owner.rental.properties', 'ti-building'),
                            $link('3. '.__('Rental Units'), 'owner.rental.units', 'ti-home-2'),
                            $link('4. '.__('Tenancy Agreements'), 'owner.rental.agreements', 'ti-file-text'),
                            $link('5. '.__('Rent Payments'), 'owner.rental.rent-payments', 'ti-receipt'),
                        ],
                        __('When needed') => [
                            $link(__('Utility Bills'), 'owner.rental.utility-bills', 'ti-bolt'),
                            $link(__('Maintenance'), 'owner.rental.maintenance', 'ti-tool'),
                        ],
                    ],
                ],
            ],
        ],
        [
            'heading' => __('Products & Stock'),
            'entries' => [
                [
                    'label' => __('Items & Services'), 'icon' => 'ti-package',
                    'sections' => [
                        null => [
                            $link(__('All Items'), 'owner.list-items', 'ti-list'),
                            $link(__('Add Item'), 'owner.itemregister', 'ti-plus'),
                            $link(__('Import Items'), 'owner.uploaditems', 'ti-file-upload'),
                        ],
                        __('Organise') => [
                            $link(__('Categories'), 'owner.categories', 'ti-category'),
                            $link(__('Units'), 'owner.units', 'ti-ruler-2', 'owner.units*'),
                        ],
                    ],
                ],
                [
                    'label' => __('Inventory'), 'icon' => 'ti-building-warehouse',
                    'sections' => [
                        null => [
                            $link(__('Purchase Orders'), 'owner.inventory.purchases', 'ti-shopping-bag', 'owner.inventory.purchases*'),
                            ...($hasPharmacy ? [$link(__('Batches & Expiry'), 'owner.batches', 'ti-pill')] : []),
                            $link(__('Stocktaking'), 'owner.stocktaking', 'ti-clipboard-list', 'owner.stocktaking*'),
                            $link(__('Stock Transfers'), 'owner.inventory.stocktransfers', 'ti-arrows-exchange'),
                        ],
                    ],
                ],
            ],
        ],
        [
            'heading' => __('People'),
            'entries' => [
                $link(__('Customers'), 'owner.people.customers', 'ti-user-heart'),
                $link(__('Suppliers'), 'owner.people.suppliers', 'ti-truck', 'owner.people.suppliers*'),
                [
                    'label' => __('Staff & Access'), 'icon' => 'ti-id-badge-2',
                    'sections' => [
                        null => [
                            $link(__('Staff'), 'owner.people.Staffs', 'ti-users'),
                            $link(__('Assign Roles'), 'owner.people.user-roles', 'ti-user-check', 'owner.people.user-roles*'),
                            $link(__('Roles & Permissions'), 'owner.people.roles', 'ti-shield-lock', 'owner.people.roles*'),
                        ],
                    ],
                ],
            ],
        ],
        [
            'heading' => __('Money'),
            'entries' => [
                [
                    'label' => __('Expenses'), 'icon' => 'ti-receipt-2',
                    'sections' => [
                        null => [
                            $link(__('All Expenses'), 'owner.expenses', 'ti-list'),
                            $link(__('Expense Categories'), 'owner.expenses.categories', 'ti-category'),
                        ],
                    ],
                ],
                [
                    'label' => __('Reports'), 'icon' => 'ti-chart-pie',
                    'sections' => [
                        null => [
                            $link(__('Profit & Loss'), 'owner.reports.profitandloss', 'ti-scale'),
                            $link(__('Sales Report'), 'owner.reports.sales', 'ti-chart-bar'),
                            $link(__('Stock Report'), 'owner.reports.stock', 'ti-packages'),
                            $link(__('Staff Commissions'), 'owner.reports.staffcommissions', 'ti-coins'),
                        ],
                    ],
                ],
            ],
        ],
        [
            'heading' => __('Settings'),
            'entries' => [
                [
                    'label' => __('Businesses'), 'icon' => 'ti-building-store',
                    'sections' => [
                        null => [
                            $link(__('My Businesses'), 'owner.businesses', 'ti-list'),
                            $link(__('Add Business'), 'owner.mybusiness', 'ti-plus'),
                        ],
                    ],
                ],
                [
                    'label' => __('Settings'), 'icon' => 'ti-settings',
                    'sections' => [
                        null => [
                            $link(__('General Settings'), 'owner.settings', 'ti-adjustments'),
                            ...($moduleKeys->contains('hotel') ? [$link(__('Hotel Settings'), 'owner.settings.hotel', 'ti-bed')] : []),
                        ],
                    ],
                ],
                $link(__('Subscription'), 'owner.subscription', 'ti-credit-card'),
            ],
        ],
    ];

    // Keep only what this user can open: links they have access to, groups whose module is enabled
    // and that still have links, and headings that still have entries.
    $visibleMenu = collect($menu)->map(function (array $block) use ($canSee, $moduleKeys) {
        $block['entries'] = collect($block['entries'])->map(function (array $entry) use ($canSee, $moduleKeys) {
            if (isset($entry['route'])) {
                return $canSee($entry['route']) ? $entry : null;
            }

            if (isset($entry['module']) && ! $moduleKeys->contains($entry['module'])) {
                return null;
            }

            $entry['sections'] = collect($entry['sections'])
                ->map(fn (array $links) => array_values(array_filter($links, fn (array $link) => $canSee($link['route']))))
                ->filter()
                ->all();

            if ($entry['sections'] === []) {
                return null;
            }

            $entry['patterns'] = collect($entry['sections'])->flatten(1)->pluck('active')->all();
            if (isset($entry['active'])) {
                $entry['patterns'][] = $entry['active'];
            }

            return $entry;
        })->filter()->values()->all();

        return $block;
    })->filter(fn (array $block) => $block['entries'] !== [])->values();
@endphp
<ul class="navbar-nav flex-column" id="miniSidebarNav">
  @foreach($visibleMenu as $block)
    @if($block['heading'])
      <li class="nav-item">
        <div class="nav-heading">{{ $block['heading'] }}</div>
        <hr class="mx-5 nav-line mb-1" />
      </li>
    @endif

    @foreach($block['entries'] as $entry)
      @if(isset($entry['route']))
        {{-- Single link --}}
        <li class="nav-item">
          <a class="nav-link {{ request()->routeIs($entry['active']) ? 'active' : '' }}" href="{{ route($entry['route']) }}">
            <span class="nav-icon"><i class="ti {{ $entry['icon'] }} fs-5"></i></span>
            <span class="text">{{ $entry['label'] }}</span>
          </a>
        </li>
      @else
        {{-- Group --}}
        @php $isOpen = request()->routeIs(...$entry['patterns']); @endphp
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle {{ $isOpen ? 'active' : '' }}"
             href="#!"
             role="button"
             data-bs-toggle="dropdown"
             aria-expanded="{{ $isOpen ? 'true' : 'false' }}">
            <span class="nav-icon"><i class="ti {{ $entry['icon'] }} fs-5"></i></span>
            <span class="text">{{ $entry['label'] }}</span>
          </a>
          <ul class="dropdown-menu flex-column {{ $isOpen ? 'show' : '' }}">
            @foreach($entry['sections'] as $sectionTitle => $links)
              @if(! $loop->first)
                <li><hr class="dropdown-divider"></li>
              @endif
              @if($sectionTitle !== '')
                <li class="nav-item"><small class="dropdown-header text-muted">{{ $sectionTitle }}</small></li>
              @endif
              @foreach($links as $item)
                <li class="nav-item">
                  <a class="dropdown-item {{ request()->routeIs($item['active']) ? 'active' : '' }}" href="{{ route($item['route']) }}">
                    <i class="ti {{ $item['icon'] }} me-2"></i>{{ $item['label'] }}
                  </a>
                </li>
              @endforeach
            @endforeach
          </ul>
        </li>
      @endif
    @endforeach
  @endforeach
</ul>

<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-bs-theme="auto" class="collapsed">
  @include('components.layouts.partials.header')
  <body>
    <!-- Vertical Sidebar -->
    <div>
      <div id="miniSidebar" >
        @include('components.layouts.partials.logo-owner')

        @include('components.layouts.partials.navbar-owner')
      </div>

      <!-- Offcanvas Sidebar -->
      <div class="offcanvasNav offcanvas offcanvas-start" tabindex="-1" id="offcanvasExample" aria-labelledby="offcanvasExampleLabel">
        <div class="offcanvas-header">
            @php
                $settings = Auth::user()->getCurrentBusinessSettings();
                $logoUrl = $settings && $settings->business_logo
                    ? asset('storage/' . $settings->business_logo)
                    : asset('images/brand/logo/logo-icon.svg');
                $businessName = $settings && $settings->business_name
                    ? $settings->business_name
                    : 'BIMS Owner';
            @endphp
            <a class='d-flex align-items-center gap-2' href="{{ route('owner.dashboard') }}">
              <img src="{{ $logoUrl }}" alt="{{ $businessName }}" style="max-height: 40px; max-width: 40px; object-fit: contain;" />
              <span class="fw-bold fs-4 site-logo-text">{{ $businessName }}</span>
            </a>
          <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="{{ __('Close') }}"></button>
        </div>
        <div class="offcanvas-body p-0">
          @include('components.layouts.partials.navbar-owner')
        </div>
      </div>

      <!-- Main Content -->
      <div id="content" class="position-relative h-100">
        <!-- navbar -->
        @include('components.layouts.partials.navbar-top-owner')

        <!-- container -->
        <div class="custom-container">
          @include('components.layouts.partials.verify-email-alert')
          @if (session()->has('subscription_warning'))
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
              <i class="ti ti-alert-triangle me-2"></i>{{ session('subscription_warning') }}
              <a href="{{ route('owner.subscription') }}" class="alert-link ms-1">{{ __('Renew now') }}</a>
              <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
          @endif

          {{ $slot }}
        </div>
      </div>
    </div>
    <!-- Libs JS -->
    <script src="{{ asset('assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/libs/simplebar/dist/simplebar.min.js') }}"></script>
    <script src="{{ asset('assets/js/theme.min.js') }}"></script>
    <script src="{{ asset('assets/js/vendors/sidebarnav.js') }}"></script>
    <script src="{{ asset('assets/js/print-report.js') }}"></script>
    @if(class_exists('ToastMagic'))
    {!! ToastMagic::scripts() !!}
    @endif
    @livewireScripts
  </body>
</html>

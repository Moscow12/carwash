{{-- For accounts from before email verification: they keep their access, and are asked on the dashboard --}}
@if (request()->routeIs('admin.dashboard', 'owner.dashboard', 'customer.dashboard') && ! Auth::user()->hasVerifiedEmail())
  <div class="alert alert-warning d-flex flex-wrap align-items-center gap-2" role="alert">
    <div class="flex-grow-1">
      <i class="ti ti-mail me-2"></i><strong>{{ __('Please verify your email address.') }}</strong>
      {{ __('We need to confirm that :email is yours.', ['email' => Auth::user()->email]) }}
    </div>
    <a href="{{ route('verification.notice') }}" class="btn btn-warning btn-sm">{{ __('Verify Now') }}</a>
  </div>
@endif

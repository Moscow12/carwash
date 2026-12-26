{{-- Less side padding than the theme's, so the logo also fits the narrow (collapsed) sidebar --}}
<div class="brand-logo" style="padding: 6px 7px;">
    <a class='d-none d-md-flex align-items-center gap-2' href="{{ route('admin.dashboard') }}">
        @include('components.layouts.partials.admin-brand')
    </a>
</div>

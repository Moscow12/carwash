@props(['icons' => []])

{{-- Soft moving lights for dark sections, with optional floating icons (up to four) on wider screens. --}}
<div aria-hidden="true">
    <span class="site-orb site-orb-1"></span>
    <span class="site-orb site-orb-2"></span>
    @if($icons)
        <div class="site-floaters d-none d-lg-block">
            @foreach($icons as $icon)<i class="fas {{ $icon }}"></i>@endforeach
        </div>
    @endif
</div>

{{-- The seal is a thin outline on a transparent background: zoom in on its centre and put it on white, so it stays readable when small and on the dark theme. --}}
<img src="{{ asset('images/brand/logo/logo-icon.svg') }}#svgView(viewBox(96,93,308,308))" alt="TechScales" width="44" height="44" class="flex-shrink-0 rounded-circle shadow-sm" style="background: #fff;" />
<span class="fw-bold fs-4 site-logo-text text-truncate" style="max-width: 175px;">{{ \App\Models\SiteSetting::siteName() }}</span>

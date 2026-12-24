{{-- Document footer shown on every printed page. --}}
<div class="doc-footer">
    <span>{{ __('Printed :format by :user', ['format' => now()->translatedFormat('d M Y H:i'), 'user' => auth()->user()?->name]) }}</span>
    <span>{{ __('Powered by Tech Scales Co. Ltd') }}</span>
</div>

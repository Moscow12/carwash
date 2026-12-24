{{-- On-screen toolbar of a print window; hidden on paper. --}}
<div class="toolbar">
    <button type="button" class="primary" onclick="window.print()">{{ __('Print / Save as PDF') }}</button>
    <button type="button" class="secondary" onclick="window.close()">{{ __('Close') }}</button>
    <small>{{ __('Choose "Save as PDF" in the print dialog to keep a file.') }}</small>
</div>

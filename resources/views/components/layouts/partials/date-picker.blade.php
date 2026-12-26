{{-- The one date picker for every date, month and datetime-local input. Include after the theme CSS. --}}
@php
    $datePickerText = [
        'today' => __('Today'), 'thisMonth' => __('This month'), 'clear' => __('Clear'), 'close' => __('Close'),
        'selectDate' => __('Select date'), 'selectMonth' => __('Select month'),
    ];
@endphp
<link rel="stylesheet" href="{{ asset('assets/css/date-picker.css') }}" />
<script src="{{ asset('assets/libs/flatpickr/dist/flatpickr.min.js') }}" defer></script>
<script src="{{ asset('assets/libs/flatpickr/dist/plugins/monthSelect/index.js') }}" defer></script>
<script src="{{ asset('assets/js/date-picker.js') }}" data-locale="{{ app()->getLocale() }}" data-text="{{ json_encode($datePickerText) }}" defer></script>

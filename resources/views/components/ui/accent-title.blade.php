{{-- A heading with one coloured part, kept as a single sentence so each language can order it: __('Our *Services*') --}}
@props(['text'])
{!! preg_replace('/\*(.+?)\*/', '<span class="gradient-text">$1</span>', e($text)) !!}

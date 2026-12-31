{{--
    A headline number that counts up, with the change since the earlier period.
    Needs: key, label, icon, tone, note, value, text (the formatted value), affixes, change (percent or null), good, versus, slice, loop. Optional: class.
    Without versus there is nothing to compare with, and the change is left out.
--}}
<div class="card kpi-card shadow-sm h-100 {{ $class ?? '' }}" style="animation-delay: {{ $loop->index * 60 }}ms">
    <div class="card-body">
        <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
            <span class="text-muted small fw-medium">{{ $label }}</span>
            <span class="kpi-icon bg-{{ $tone }}-subtle text-{{ $tone }}" data-print-exclude><i class="ti {{ $icon }} fs-4"></i></span>
        </div>
        <div class="kpi-value {{ $value < 0 ? 'text-danger' : '' }}" wire:key="kpi-value-{{ $key }}-{{ $slice }}-{{ round($value) }}">
            <span class="visually-hidden" data-print-exclude>{{ $text }}</span>
            <span aria-hidden="true" x-data="{
                run(end, prefix, suffix) {
                    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                    const el = this.$root, final = el.textContent, start = performance.now();
                    const tick = (now) => {
                        const progress = Math.min(1, Math.max(0, (now - start) / 800));
                        const shown = Math.round(Math.abs(end) * (1 - (1 - progress) ** 3)).toLocaleString('en-US');
                        el.textContent = progress < 1 ? (end < 0 ? '−' : '') + prefix + shown + suffix : final;
                        if (progress < 1) requestAnimationFrame(tick);
                    };
                    requestAnimationFrame(tick);
                }
            }" x-init="run({{ round($value) }}, @js($affixes[0]), @js($affixes[1]))">{{ $text }}</span>
        </div>
        @if(($versus ?? null) !== null)
        <div class="small mt-1">
            @if($change === null)
                <span class="text-muted">{{ __('Nothing earlier to compare') }}</span>
            @else
                <span class="fw-semibold text-{{ $good ? 'success' : 'danger' }}"><i class="ti ti-arrow-{{ $change >= 0 ? 'up' : 'down' }}-right"></i> {{ $change >= 0 ? '+' : '−' }}{{ abs($change) }}%</span>
                <span class="text-muted">{{ $versus }}</span>
            @endif
        </div>
        @endif
        <div class="small text-muted mt-1">{{ $note }}</div>
    </div>
</div>

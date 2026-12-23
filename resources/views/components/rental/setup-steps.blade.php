@props(['setup', 'page' => null, 'locale' => null])

{{-- The numbered setup steps in one row. Shown until every step is done. --}}
@if($setup && ! $setup->isComplete())
    @php
        $t = fn (string $text, array $replace = []) => __($text, $replace, $locale);
        $next = $setup->current();
    @endphp
    <div class="card mb-4 rental-steps" style="border: 1px solid var(--ds-border-color); border-radius: 16px;">
        <style>
            .rental-steps ol { display: grid; grid-template-columns: repeat(5, 1fr); }
            .rental-steps li { position: relative; text-align: center; font-size: .8rem; }
            .rental-steps li:not(:first-child)::before { content: ''; position: absolute; top: 16px; right: calc(50% + 20px); width: calc(100% - 40px); height: 2px; background: var(--ds-border-color); }
            .rental-steps li.reached:not(:first-child)::before { background: var(--ds-primary); }
            .rental-steps .dot { width: 34px; height: 34px; margin: 0 auto 6px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; border: 2px solid var(--ds-border-color); color: var(--ds-secondary-color); }
            .rental-steps .done .dot { background: var(--ds-primary); border-color: var(--ds-primary); color: #fff; }
            .rental-steps .current .dot { border-color: var(--ds-primary); color: var(--ds-primary); box-shadow: 0 0 0 4px rgba(var(--ds-primary-rgb), .15); }
            @media (max-width: 575.98px) { .rental-steps li .name { display: none; } }
        </style>
        <div class="card-body">
            <ol class="list-unstyled mb-3">
                @foreach($setup->steps as $step)
                    <li class="{{ $step['state'] }} {{ $step['state'] !== 'later' ? 'reached' : '' }}">
                        <span class="dot">@if($step['state'] === 'done')<i class="ti ti-check" aria-hidden="true"></i>@else{{ $step['number'] }}@endif</span>
                        <span class="name {{ $step['key'] === $page ? 'fw-bold' : 'text-muted' }}">{{ $t($step['title']) }}</span>
                    </li>
                @endforeach
            </ol>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span>
                    <strong>{{ $t('Step :number', ['number' => $next['number']]) }}:</strong>
                    {{ $next['key'] === 'agreements' && $setup->waitingForSignature ? $t('Your agreement is a draft. Activate it once it is signed.') : $t($next['title']) }}
                </span>
                <span class="d-flex gap-2">
                    <a href="{{ route('owner.rental.guide') }}" class="btn btn-sm btn-outline-secondary">{{ $t('How it works') }}</a>
                    @if($next['key'] !== $page)
                        <a href="{{ $setup->url($next) }}" class="btn btn-sm btn-primary">{{ $t('Go to step :number', ['number' => $next['number']]) }}<i class="ti ti-arrow-right ms-1"></i></a>
                    @endif
                </span>
            </div>
        </div>
    </div>
@endif

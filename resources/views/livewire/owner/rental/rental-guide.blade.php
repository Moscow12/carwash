<div class="rental-guide">
    <style>
        .rental-guide { max-width: 860px; margin: 0 auto; }
        .rental-guide .progress-track { height: 10px; border-radius: 999px; background: var(--ds-border-color); overflow: hidden; }
        .rental-guide .progress-track > span { display: block; height: 100%; border-radius: 999px; background: var(--ds-primary); animation: guide-fill .8s ease-out; }
        .rental-guide .step { position: relative; padding: 0 0 20px 64px; animation: guide-rise .4s ease-out backwards; }
        .rental-guide .step:not(:last-child)::before { content: ''; position: absolute; left: 21px; top: 44px; bottom: 0; width: 2px; background: var(--ds-border-color); }
        .rental-guide .step.done:not(:last-child)::before { background: var(--ds-primary); }
        .rental-guide .step-number { position: absolute; left: 0; top: 0; width: 44px; height: 44px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1.1rem; border: 2px solid var(--ds-border-color); background: var(--ds-body-bg); color: var(--ds-secondary-color); }
        .rental-guide .step.done .step-number { background: var(--ds-primary); border-color: var(--ds-primary); color: #fff; }
        .rental-guide .step.current .step-number { border-color: var(--ds-primary); color: var(--ds-primary); box-shadow: 0 0 0 5px rgba(var(--ds-primary-rgb), .15); }
        .rental-guide .step-card { border: 1px solid var(--ds-border-color); border-radius: 16px; padding: 18px 20px; background: var(--ds-card-bg, var(--ds-body-bg)); }
        .rental-guide .step.current .step-card { border-color: var(--ds-primary); box-shadow: 0 8px 24px rgba(0, 0, 0, .07); }
        .rental-guide .step-card li { margin-bottom: 4px; }
        @keyframes guide-rise { from { opacity: 0; transform: translateY(12px); } }
        @keyframes guide-fill { from { width: 0; } }
        @media (max-width: 575.98px) { .rental-guide .step { padding-left: 50px; } .rental-guide .step-number { width: 36px; height: 36px; } .rental-guide .step:not(:last-child)::before { left: 17px; top: 36px; } }
        @media (prefers-reduced-motion: reduce) { .rental-guide * { animation: none !important; } }
    </style>
    @php
        $help = [
            'landlords' => [
                'why' => __('The landlord is the owner of the property. Every property and agreement belongs to a landlord.'),
                'do' => [
                    __('You are added as a landlord automatically when you open a rental business.'),
                    __('If you manage property for other people, add each owner with their name and phone number.'),
                ],
            ],
            'properties' => [
                'why' => __('A property is the building or plot, for example a block of flats or a house.'),
                'do' => [
                    __('Choose the landlord who owns it.'),
                    __('Enter its name, type and location.'),
                ],
            ],
            'units' => [
                'why' => __('A unit is the part one tenant rents: a room, a flat or the whole house.'),
                'do' => [
                    __('Choose the property, then give the unit a number, for example A-12.'),
                    __('Set the monthly rent and the deposit.'),
                    __('Leave the status as Vacant so it can be rented out.'),
                ],
            ],
            'agreements' => [
                'why' => __('The agreement joins the tenant to the unit and sets the rent, the deposit and the dates.'),
                'do' => [
                    __('Choose the landlord, the property and the vacant unit.'),
                    __('Choose the tenant, or press "Quick-add new tenant" to register a new one.'),
                    __('Enter the start date, duration, rent and how often it is paid. Save it as a Draft.'),
                    __('Check the details with the tenant and sign your contract together.'),
                    __('Then open the menu on that agreement and choose Activate. The unit becomes Occupied.'),
                ],
            ],
            'payments' => [
                'why' => __('Record rent as it comes in, so you always know who has paid and who still owes.'),
                'do' => [
                    __('Choose the agreement and the month being paid for.'),
                    __('Enter the amount and how it was paid. Part payments are fine.'),
                ],
            ],
        ];
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <h3 class="mb-1">{{ __('Step-by-Step Guide') }}</h3>
            <p class="text-muted mb-0">{{ __('What to register first, and what comes next, until rent is coming in') }}</p>
        </div>
        @if($businesses->count() > 1)
            <select wire:model.live="selectedBusiness" class="form-select" style="width: 240px;" aria-label="{{ __('Rental Business') }}">
                @foreach($businesses as $business)
                    <option value="{{ $business->id }}" wire:key="guide-business-{{ $business->id }}">{{ $business->name }}</option>
                @endforeach
            </select>
        @endif
    </div>

    @if(! $setup)
        <div class="alert alert-warning">
            <i class="ti ti-alert-triangle me-2"></i>{{ __('First add a business of type Rental. The steps start after that.') }}
            <a href="{{ route('owner.businesses') }}" class="alert-link">{{ __('My Businesses') }}</a>
        </div>
    @else
        <div class="mb-4">
            <div class="d-flex justify-content-between small mb-2">
                <span class="fw-semibold">{{ $setup->isComplete() ? __('All steps are done. Your rental business is ready.') : __('Next: step :number', ['number' => $setup->current()['number']]) }}</span>
                <span class="text-muted">{{ __(':done of :total steps done', ['done' => $setup->doneCount(), 'total' => $setup->steps->count()]) }}</span>
            </div>
            <div class="progress-track"><span style="width: {{ $setup->doneCount() / $setup->steps->count() * 100 }}%"></span></div>
        </div>

        <ol class="list-unstyled mb-4" wire:key="guide-{{ $businessId }}">
            @foreach($setup->steps as $step)
                <li class="step {{ $step['state'] }}" wire:key="step-{{ $step['key'] }}" style="animation-delay: {{ $loop->index * 70 }}ms" @if($step['state'] === 'current') aria-current="step" @endif>
                    <span class="step-number" aria-hidden="true">@if($step['state'] === 'done')<i class="ti ti-check"></i>@else{{ $step['number'] }}@endif</span>
                    <div class="step-card">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-1">
                            <h5 class="mb-0">{{ __('Step :number', ['number' => $step['number']]) }}: {{ __($step['title']) }}</h5>
                            @if($step['state'] === 'done')
                                <span class="badge bg-success-subtle text-success">{{ __('Done') }} · {{ number_format($step['count']) }}</span>
                            @elseif($step['key'] === 'agreements' && $setup->waitingForSignature)
                                <span class="badge bg-warning-subtle text-warning">{{ __('Draft waiting to be signed') }}</span>
                            @endif
                        </div>
                        <p class="text-muted mb-2">{{ $help[$step['key']]['why'] }}</p>
                        <details @if($step['state'] === 'current') open @endif>
                            <summary class="small text-primary mb-2">{{ __('What to do') }}</summary>
                            <ul class="small ps-3 mb-3">
                                @foreach($help[$step['key']]['do'] as $line)
                                    <li>{{ $line }}</li>
                                @endforeach
                            </ul>
                        </details>
                        @if($step['state'] === 'current')
                            <a href="{{ $setup->url($step) }}" class="btn btn-primary">
                                {{ $step['key'] === 'agreements' && $setup->waitingForSignature ? __('Open the draft and activate it') : __($step['action']) }}<i class="ti ti-arrow-right ms-2"></i>
                            </a>
                        @elseif($step['state'] === 'done')
                            <a href="{{ $setup->url($step) }}" class="btn btn-sm btn-outline-secondary">{{ __('View or add more') }}</a>
                        @else
                            <small class="text-muted"><i class="ti ti-lock me-1"></i>{{ __('Finish step :number first', ['number' => $setup->current()['number']]) }}</small>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>

        <h5 class="mb-3">{{ __('Every month after that') }}</h5>
        <div class="row g-3">
            @foreach([
                ['owner.rental.rent-payments', 'ti-receipt', __('Rent Payments'), __('See who has paid and who still owes')],
                ['owner.rental.utility-bills', 'ti-bolt', __('Utility Bills'), __('Issue water and electricity bills')],
                ['owner.rental.maintenance', 'ti-tool', __('Maintenance'), __('Log repairs and what they cost')],
            ] as [$routeName, $icon, $title, $text])
                <div class="col-md-4">
                    <a href="{{ route($routeName, ['business' => $businessId]) }}" class="step-card d-block h-100 text-decoration-none text-reset">
                        <i class="ti {{ $icon }} fs-3 text-primary"></i>
                        <div class="fw-semibold mt-1">{{ $title }}</div>
                        <small class="text-muted">{{ $text }}</small>
                    </a>
                </div>
            @endforeach
        </div>
    @endif
</div>

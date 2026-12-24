<div>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">{{ __('Manage Subscriptions') }}</h3>
        <a href="{{ route('admin.subscription-payments') }}" class="btn btn-outline-secondary">
            <i class="ti ti-report-money me-1"></i>{{ __('Payments Report') }}
        </a>
    </div>

    @if (session()->has('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="ti ti-check me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="ti ti-alert-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <input type="text" wire:model.live.debounce.300ms="search" class="form-control" placeholder="{{ __('Search businesses...') }}">
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('Business') }}</th>
                            <th>{{ __('Plan') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Expires') }}</th>
                            <th class="text-end">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($businesses as $business)
                        @php($sub = $business->subscription)
                        <tr>
                            <td class="fw-semibold">{{ $business->name }}</td>
                            <td>{{ $sub && $sub->plan ? $sub->plan->name : '—' }}</td>
                            <td>
                                @if ($sub)
                                    <span class="badge bg-{{ $sub->isExpiringSoon() ? 'warning' : ($sub->isActive() ? 'success' : 'secondary') }}">
                                        {{ $sub->isExpiringSoon() ? __('Expiring Soon') : __(ucfirst($sub->status)) }}
                                    </span>
                                @else
                                    <span class="badge bg-secondary">{{ __('None') }}</span>
                                @endif
                            </td>
                            <td>{{ $sub && $sub->expires_at ? $sub->expires_at->format('Y-m-d') : '—' }}</td>
                            <td class="text-end">
                                <button wire:click="openManage('{{ $business->id }}')" class="btn btn-sm btn-outline-primary">
                                    <i class="ti ti-credit-card me-1"></i>{{ __('Manage') }}
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">{{ __('No businesses found') }}</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-transparent">{{ $businesses->links() }}</div>
    </div>

    @if($showManageModal)
    <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.5);">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="ti ti-credit-card me-2"></i>{{ __('Manage Subscription') }} — {{ $manageBusinessName }}
                    </h5>
                    <button type="button" class="btn-close" wire:click="closeManage"></button>
                </div>
                <div class="modal-body">
                    <ul class="nav nav-pills nav-fill mb-3">
                        <li class="nav-item">
                            <button type="button" wire:click="$set('manageAction', 'assign')" class="nav-link {{ $manageAction === 'assign' ? 'active' : '' }}">{{ __('Assign / Change') }}</button>
                        </li>
                        <li class="nav-item">
                            <button type="button" wire:click="$set('manageAction', 'extend')" class="nav-link {{ $manageAction === 'extend' ? 'active' : '' }}">{{ __('Extend') }}</button>
                        </li>
                        <li class="nav-item">
                            <button type="button" wire:click="$set('manageAction', 'manual')" class="nav-link {{ $manageAction === 'manual' ? 'active' : '' }}">{{ __('Manual Payment') }}</button>
                        </li>
                        <li class="nav-item">
                            <button type="button" wire:click="$set('manageAction', 'pesapal')" class="nav-link {{ $manageAction === 'pesapal' ? 'active' : '' }}">Pesapal</button>
                        </li>
                    </ul>

                    @if ($manageAction === 'assign')
                        <p class="text-muted small">{{ __('Directly assign or change this business\'s plan and activate it immediately. No payment is recorded — use this for admin overrides.') }}</p>
                        <div class="mb-3">
                            <label class="form-label">{{ __('Plan') }}</label>
                            <select wire:model="selectedPlanId" class="form-select @error('selectedPlanId') is-invalid @enderror">
                                <option value="">{{ __('Select a plan...') }}</option>
                                @foreach($plans as $plan)
                                    <option value="{{ $plan->id }}">{{ $plan->name }} — {{ number_format($plan->fee_amount, 2) }} {{ $plan->currency }} / {{ __($plan->billing_interval_label) }}</option>
                                @endforeach
                            </select>
                            @error('selectedPlanId')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <button type="button" class="btn btn-primary" wire:click="assignPlan">
                            <span wire:loading.remove wire:target="assignPlan"><i class="ti ti-check me-1"></i>{{ __('Assign & Activate') }}</span>
                            <span wire:loading wire:target="assignPlan">{{ __('Saving...') }}</span>
                        </button>
                    @endif

                    @if ($manageAction === 'extend')
                        <p class="text-muted small">{{ __('Extend the current plan\'s period. If still active, extension adds on top of the current expiry date; otherwise it starts from today.') }}</p>
                        <div class="mb-3">
                            <label class="form-label">{{ __('Number of billing cycles to add') }}</label>
                            <input type="number" min="1" max="24" wire:model="extendCycles" class="form-control @error('extendCycles') is-invalid @enderror">
                            @error('extendCycles')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <button type="button" class="btn btn-primary" wire:click="extendSubscription">
                            <span wire:loading.remove wire:target="extendSubscription"><i class="ti ti-calendar-plus me-1"></i>{{ __('Extend') }}</span>
                            <span wire:loading wire:target="extendSubscription">{{ __('Saving...') }}</span>
                        </button>
                    @endif

                    @if ($manageAction === 'manual')
                        <p class="text-muted small">{{ __('Record an offline payment (cash, bank transfer, etc). This creates a completed transaction marked as') }} <strong>{{ __('manual') }}</strong> {{ __('in the payments report and activates the subscription immediately.') }}</p>
                        <div class="mb-3">
                            <label class="form-label">{{ __('Plan') }}</label>
                            <select wire:model="selectedPlanId" class="form-select @error('selectedPlanId') is-invalid @enderror">
                                <option value="">{{ __('Select a plan...') }}</option>
                                @foreach($plans as $plan)
                                    <option value="{{ $plan->id }}">{{ $plan->name }} — {{ number_format($plan->fee_amount, 2) }} {{ $plan->currency }} / {{ __($plan->billing_interval_label) }}</option>
                                @endforeach
                            </select>
                            @error('selectedPlanId')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <button type="button" class="btn btn-success" wire:click="recordManualPayment" wire:confirm="{{ __('Confirm the offline payment was received before marking this as paid.') }}">
                            <span wire:loading.remove wire:target="recordManualPayment"><i class="ti ti-cash me-1"></i>{{ __('Mark as Paid') }}</span>
                            <span wire:loading wire:target="recordManualPayment">{{ __('Saving...') }}</span>
                        </button>
                    @endif

                    @if ($manageAction === 'pesapal')
                        <p class="text-muted small">{{ __('Start a real Pesapal payment for this business. You will be redirected to Pesapal\'s hosted payment page to complete it.') }}</p>
                        <div class="mb-3">
                            <label class="form-label">{{ __('Plan') }}</label>
                            <select wire:model="selectedPlanId" class="form-select @error('selectedPlanId') is-invalid @enderror">
                                <option value="">{{ __('Select a plan...') }}</option>
                                @foreach($plans as $plan)
                                    <option value="{{ $plan->id }}">{{ $plan->name }} — {{ number_format($plan->fee_amount, 2) }} {{ $plan->currency }} / {{ __($plan->billing_interval_label) }}</option>
                                @endforeach
                            </select>
                            @error('selectedPlanId')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <button type="button" class="btn btn-primary" wire:click="payViaPesapal" wire:loading.attr="disabled" wire:target="payViaPesapal">
                            <span wire:loading.remove wire:target="payViaPesapal"><i class="ti ti-brand-google-analytics me-1"></i>{{ __('Pay via Pesapal') }}</span>
                            <span wire:loading wire:target="payViaPesapal">{{ __('Redirecting...') }}</span>
                        </button>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" wire:click="closeManage">{{ __('Close') }}</button>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>

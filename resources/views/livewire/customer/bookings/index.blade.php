<div>
    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">{{ __('My Bookings') }}</h3>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent">
            <div class="row align-items-center">
                <div class="col-md-4">
                    <x-forms.select2
                        name="statusFilter"
                        :options="[['id' => '', 'name' => __('All Statuses')], ['id' => 'pending', 'name' => __('Pending')], ['id' => 'confirmed', 'name' => __('Confirmed')], ['id' => 'completed', 'name' => __('Completed')], ['id' => 'cancelled', 'name' => __('Cancelled')]]"
                        wire:model.live="statusFilter"
                        :placeholder="__('All Statuses')"
                        wrapper="false"
                    />
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('Business') }}</th>
                            <th>{{ __('Service') }}</th>
                            <th>{{ __('Booking Date') }}</th>
                            <th>{{ __('Plate Number') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($bookings as $booking)
                        <tr>
                            <td>{{ $booking->business->name ?? '-' }}</td>
                            <td>{{ $booking->item->name ?? '-' }}</td>
                            <td>{{ $booking->booking_date->translatedFormat('M d, Y H:i') }}</td>
                            <td>{{ $booking->plate_number ?? '-' }}</td>
                            <td>
                                <span class="badge bg-{{ $booking->status === 'completed' ? 'success' : ($booking->status === 'pending' ? 'warning' : ($booking->status === 'confirmed' ? 'info' : 'danger')) }}">
                                    {{ __(ucfirst($booking->status)) }}
                                </span>
                            </td>
                            <td>
                                @if($booking->status === 'pending')
                                <button wire:click="cancelBooking('{{ $booking->id }}')"
                                        wire:confirm="{{ __('Are you sure you want to cancel this booking?') }}"
                                        class="btn btn-sm btn-outline-danger">
                                    {{ __('Cancel') }}
                                </button>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-4">
                                {{ __('No bookings found.') }} <a href="{{ route('customer.businesses') }}">{{ __('Browse carwashes') }}</a> {{ __('to make a booking.') }}
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-transparent">
            {{ $bookings->links() }}
        </div>
    </div>
</div>

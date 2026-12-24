<?php

namespace App\Livewire\Customer\Businesses;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Illuminate\Support\Facades\Auth;
use App\Models\Business;
use App\Models\Booking;
use App\Models\items;

#[Layout('components.layouts.app-customer')]
class Details extends Component
{
    public $business;
    public $services = [];
    public $selectedService = '';
    public $bookingDate = '';
    public $plateNumber = '';
    public $notes = '';
    public $showBookingModal = false;

    public function mount($id)
    {
        $this->business = Business::with(['regions', 'districts', 'wards', 'streets'])
            ->findOrFail($id);

        $this->services = items::where('business_id', $id)
            ->where('status', 'active')
            ->where('type', 'Service')
            ->get();
    }

    public function openBookingModal($serviceId)
    {
        $this->selectedService = $serviceId;
        $this->showBookingModal = true;
    }

    public function closeBookingModal()
    {
        $this->showBookingModal = false;
        $this->reset(['selectedService', 'bookingDate', 'plateNumber', 'notes']);
    }

    public function createBooking()
    {
        $this->validate([
            'selectedService' => 'required|exists:items,id',
            'bookingDate' => 'required|date|after:now',
            'plateNumber' => 'nullable|string|max:20',
        ]);

        Booking::create([
            'customer_id' => Auth::id(),
            'business_id' => $this->business->id,
            'item_id' => $this->selectedService,
            'booking_date' => $this->bookingDate,
            'plate_number' => $this->plateNumber,
            'notes' => $this->notes,
            'status' => 'pending',
        ]);

        $this->closeBookingModal();
        session()->flash('success', __('Booking created successfully!'));
    }

    public function render()
    {
        return view('livewire.customer.businesses.details');
    }
}

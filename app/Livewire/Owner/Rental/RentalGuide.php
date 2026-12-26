<?php

namespace App\Livewire\Owner\Rental;

use App\Models\Business;
use App\Support\RentalSetup;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app-owner')]
class RentalGuide extends Component
{
    public ?string $selectedBusiness = null;

    public function mount(): void
    {
        $this->selectedBusiness = RentalSetup::unfinishedFor(Auth::user())?->businessId;
    }

    public function render()
    {
        $businesses = Business::where('owner_id', Auth::id())->active()->where('type', 'rental')->orderBy('name')->get(['id', 'name']);
        $businessId = $this->selectedBusiness ?: $businesses->first()?->id;

        // The browser can change this value, so check it on every request
        abort_unless($businessId === null || $businesses->contains('id', $businessId), 403);

        return view('livewire.owner.rental.rental-guide', [
            'businesses' => $businesses,
            'businessId' => $businessId,
            'setup' => $businessId ? new RentalSetup($businessId) : null,
        ]);
    }
}

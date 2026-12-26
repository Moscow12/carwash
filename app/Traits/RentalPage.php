<?php

namespace App\Traits;

use App\Models\Business;
use Illuminate\Support\Facades\Auth;

/** For the rental pages that work on one $selectedBusiness and have an openAddModal(). */
trait RentalPage
{
    /** Links from the step-by-step guide choose the business and can open the form: ?business={id}&add=1 */
    public function mountRentalPage(): void
    {
        $businessId = request()->query('business');

        if (is_string($businessId) && $this->ownsRentalBusiness($businessId)) {
            $this->selectedBusiness = $businessId;
        }

        if ($this->selectedBusiness && request()->boolean('add')) {
            $this->openAddModal();
        }
    }

    /** The browser can change this value, so check it before it is used. */
    public function updatedRentalPage(string $property, mixed $value): void
    {
        if ($property === 'selectedBusiness' && $value) {
            abort_unless($this->ownsRentalBusiness((string) $value), 403);
        }
    }

    private function ownsRentalBusiness(string $id): bool
    {
        return Business::where('owner_id', Auth::id())->where('type', 'rental')->active()->whereKey($id)->exists();
    }
}

<?php

namespace App\Traits;

use Illuminate\Support\Facades\Auth;

trait HasBusinessAccess
{
    /**
     * Get businesses accessible by current user
     * - Owners see their owned businesses
     * - Staff see only assigned businesses from user_business_roles
     */
    public function getAccessibleBusinesses()
    {
        return Auth::user()->assignedBusinesses();
    }

    /**
     * Get business IDs accessible by current user
     */
    public function getAccessibleBusinessIds(): array
    {
        return $this->getAccessibleBusinesses()->pluck('id')->toArray();
    }

    /**
     * Businesses to offer in a select, as id => name: the active ones, plus the
     * one a record being edited already belongs to.
     *
     * @return array<string, string>
     */
    protected function selectableBusinesses(?string $keepId = null): array
    {
        return $this->getAccessibleBusinesses()->activeOr($keepId)->orderBy('name')->pluck('name', 'id')->all();
    }

    /**
     * Check if current user has access to a specific business
     */
    public function hasAccessToBusiness(string $businessId): bool
    {
        return in_array($businessId, $this->getAccessibleBusinessIds());
    }

    /**
     * Stop with a 403 unless the current user may use this business.
     * Public Livewire properties can be changed in the browser, so check before every read or write.
     */
    protected function authorizeBusiness(?string $businessId): void
    {
        abort_unless($businessId && $this->hasAccessToBusiness($businessId), 403);
    }

    /**
     * Get the first accessible business for current user
     */
    public function getFirstAccessibleBusiness()
    {
        return $this->getAccessibleBusinesses()->first();
    }
}

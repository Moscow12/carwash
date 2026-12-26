<?php

namespace App\Support;

use App\Models\Business;
use App\Models\Landlord;
use App\Models\Property;
use App\Models\RentalUnit;
use App\Models\RentPayment;
use App\Models\TenancyAgreement;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * How far a rental business is with its five setup steps. Each step needs the one before it.
 * Titles are translation keys; the menu uses the same numbers.
 */
class RentalSetup
{
    /** @var Collection<int, array{number: int, key: string, title: string, action: string, icon: string, route: string, count: int, state: string}> */
    public readonly Collection $steps;

    /** An agreement is written but still a draft, so it is waiting for signatures. */
    public readonly bool $waitingForSignature;

    public function __construct(public readonly string $businessId)
    {
        $inBusiness = fn ($query) => $query->where('business_id', $businessId);
        $agreements = TenancyAgreement::whereHas('landlord', $inBusiness);
        $signed = (clone $agreements)->where('agreement_status', '!=', 'draft')->count();

        $steps = collect([
            ['landlords', 'Register the landlord', 'Add Landlord', 'ti-user', 'owner.rental.landlords', Landlord::where('business_id', $businessId)->count()],
            ['properties', 'Add a property', 'Add Property', 'ti-building', 'owner.rental.properties', Property::whereHas('landlord', $inBusiness)->count()],
            ['units', 'Add the units to rent out', 'Add Unit', 'ti-home-2', 'owner.rental.units', RentalUnit::whereHas('property.landlord', $inBusiness)->count()],
            ['agreements', 'Sign the tenancy agreement', 'New Agreement', 'ti-file-text', 'owner.rental.agreements', $signed],
            ['payments', 'Record the first rent payment', 'Record Payment', 'ti-cash', 'owner.rental.rent-payments', RentPayment::whereHas('agreement.landlord', $inBusiness)->count()],
        ]);

        $current = $steps->search(fn ($step) => $step[5] === 0);

        $this->steps = $steps->map(fn ($step, $index) => [
            'number' => $index + 1,
            'key' => $step[0],
            'title' => $step[1],
            'action' => $step[2],
            'icon' => $step[3],
            'route' => $step[4],
            'count' => $step[5],
            'state' => match (true) {
                $step[5] > 0 => 'done',
                $index === $current => 'current',
                default => 'later',
            },
        ]);

        $this->waitingForSignature = $signed === 0 && $agreements->exists();
    }

    /** The first of the owner's rental businesses that still has steps to do. */
    public static function unfinishedFor(User $user): ?self
    {
        return Business::where('owner_id', $user->id)->where('type', 'rental')->active()->orderBy('name')->pluck('id')
            ->map(fn ($id) => new self($id))
            ->first(fn (self $setup) => ! $setup->isComplete());
    }

    public function isComplete(): bool
    {
        return $this->current() === null;
    }

    public function current(): ?array
    {
        return $this->steps->firstWhere('state', 'current');
    }

    public function doneCount(): int
    {
        return $this->steps->where('state', 'done')->count();
    }

    /** Opens the step's page on this business, with the form ready when there is something to add. */
    public function url(array $step): string
    {
        $openForm = $step['state'] === 'current' && ! ($step['key'] === 'agreements' && $this->waitingForSignature);

        return route($step['route'], ['business' => $this->businessId] + ($openForm ? ['add' => 1] : []));
    }
}

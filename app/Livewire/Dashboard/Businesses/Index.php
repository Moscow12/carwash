<?php

namespace App\Livewire\Dashboard\Businesses;

use App\Models\Business;
use App\Models\Module;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class Index extends Component
{
    use WithPagination;

    public $search = '';

    #[Url(as: 'type')]
    public $typeFilter = '';

    // Type and modules modal state
    public bool $showManageModal = false;
    #[Locked]
    public ?string $manageBusinessId = null;
    public ?string $manageBusinessName = null;

    public $type = '';

    /** module_id => bool (checked state in the modal) */
    public array $selectedModules = [];

    public function openManage(string $businessId): void
    {
        $business = Business::with('modules')->findOrFail($businessId);

        $this->manageBusinessId = $business->id;
        $this->manageBusinessName = $business->name;
        $this->type = $business->type ?? '';
        $this->resetValidation();

        // Pre-check the modules already granted (and active) for this business.
        $assigned = $business->modules
            ->filter(fn ($m) => (bool) ($m->pivot->is_active ?? true))
            ->pluck('id')
            ->all();

        $this->selectedModules = Module::pluck('id')
            ->mapWithKeys(fn ($id) => [$id => in_array($id, $assigned, true)])
            ->all();

        $this->showManageModal = true;
    }

    /** A new type needs its own module (a pharmacy sells through the POS), so switch that on; the admin can still change it. */
    public function updatedType(): void
    {
        $moduleId = Module::where('key', Module::keyForBusinessType($this->type))->value('id');

        if ($moduleId) {
            $this->selectedModules[$moduleId] = true;
        }
    }

    public function saveManage(): void
    {
        if (!$this->manageBusinessId) {
            return;
        }

        $business = Business::findOrFail($this->manageBusinessId);

        $this->validate(['type' => ['required', Rule::in(array_keys(Business::types()))]]);

        // Batches & Expiry is only shown to pharmacies, so stock in batches would be left where nobody can manage it
        if ($business->isPharmacy() && $this->type !== 'pharmacy' && $business->hasBatchStock()) {
            $this->addError('type', __('This pharmacy still has stock in batches. Sell or write off those batches before changing the type.'));

            return;
        }

        // Build the sync payload: only the checked modules, all active.
        $sync = [];
        foreach ($this->selectedModules as $moduleId => $checked) {
            if ($checked) {
                $sync[$moduleId] = ['is_active' => true];
            }
        }

        DB::transaction(function () use ($business, $sync) {
            $business->update(['type' => $this->type]);
            $business->modules()->sync($sync);
            $business->ensureOwnerIsLandlord();
        });

        session()->flash('success', __(':business updated.', ['business' => $business->name]));
        $this->closeManage();
    }

    public function closeManage(): void
    {
        $this->showManageModal = false;
        $this->manageBusinessId = null;
        $this->manageBusinessName = null;
        $this->type = '';
        $this->selectedModules = [];
        $this->resetValidation();
    }

    public function updatingTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    /** 'carwash' and 'car_wash' are the same type to people. */
    public function sameType(string $type): array
    {
        return $type === 'carwash' ? ['carwash', 'car_wash'] : [$type];
    }

    public function render()
    {
        $businesses = Business::when($this->search, function ($query) {
                $query->where('name', 'like', '%' . $this->search . '%');
            })
            ->when($this->typeFilter, fn ($query) => $query->whereIn('type', $this->sameType($this->typeFilter)))
            ->with(['owner', 'modules'])
            ->orderBy('name')->orderBy('id')
            ->paginate(10);

        return view('livewire.dashboard.businesses.index', [
            'businesses' => $businesses,
            'types' => Business::types(),
            'typeCounts' => Business::whereNotNull('type')->selectRaw('type, COUNT(*) as total')->groupBy('type')->pluck('total', 'type'),
            'allModules' => Module::orderBy('name')->get(),
        ]);
    }
}

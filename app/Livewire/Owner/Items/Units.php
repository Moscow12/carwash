<?php

namespace App\Livewire\Owner\Items;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use App\Models\unit;
use App\Support\CommonUnits;

#[Layout('components.layouts.app-owner')]
class Units extends Component
{
    use WithPagination;

    public $search = '';
    /** Card picked above the table: '' (all), parts, whole or inactive. */
    public $filter = '';
    public $showModal = false;
    public $showLoadModal = false;
    /** Names of the common units ticked for loading. */
    public $unitsToLoad = [];
    public $editMode = false;
    public $unitId = null;

    // Form fields
    public $name = '';
    public $symbol = '';
    public $allow_decimal = false;
    public $description = '';
    public $status = 'active';

    protected $rules = [
        'name' => 'required|string|max:255',
        'symbol' => 'nullable|string|max:20',
        'allow_decimal' => 'boolean',
        'description' => 'nullable|string|max:500',
        'status' => 'required|in:active,inactive',
    ];

    /** Tick "sold in parts" for a new kg, litre or metre; the user can still untick it. */
    public function updated($property): void
    {
        if (! $this->editMode && in_array($property, ['name', 'symbol'], true) && unit::isMeasured($this->$property)) {
            $this->allow_decimal = true;
        }
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function quickFilter(string $filter): void
    {
        $this->filter = $filter;
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'filter']);
        $this->resetPage();
    }

    public function openModal()
    {
        $this->resetForm();
        $this->editMode = false;
        $this->showModal = true;
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->resetForm();
    }

    public function resetForm()
    {
        $this->reset(['name', 'symbol', 'allow_decimal', 'description', 'status', 'unitId', 'editMode']);
        $this->status = 'active';
        $this->resetValidation();
    }

    public function edit($id)
    {
        $unit = unit::findOrFail($id);
        $this->unitId = $unit->id;
        $this->name = $unit->name;
        $this->symbol = $unit->symbol ?? '';
        $this->allow_decimal = (bool) $unit->allow_decimal;
        $this->description = $unit->description ?? '';
        $this->status = $unit->status ?? 'active';
        $this->editMode = true;
        $this->showModal = true;
    }

    public function save()
    {
        $this->validate();

        $data = [
            'name' => $this->name,
            'symbol' => $this->symbol,
            'allow_decimal' => (bool) $this->allow_decimal,
            'description' => $this->description,
            'status' => $this->status,
        ];

        if ($this->editMode && $this->unitId) {
            $unit = unit::findOrFail($this->unitId);
            $unit->update($data);
            session()->flash('success', __('Unit updated successfully!'));
        } else {
            unit::create($data);
            session()->flash('success', __('Unit created successfully!'));
        }

        $this->closeModal();
    }

    /** Offer the common units that are not registered yet, all ticked. */
    public function openLoadModal(): void
    {
        $this->resetValidation();
        $this->unitsToLoad = array_keys(CommonUnits::missing());
        $this->showLoadModal = true;
    }

    public function closeLoadModal(): void
    {
        $this->reset(['showLoadModal', 'unitsToLoad']);
        $this->resetValidation();
    }

    public function loadUnits(): void
    {
        $this->validate(['unitsToLoad' => 'required|array'], ['unitsToLoad.required' => __('Tick at least one unit.')]);

        $added = CommonUnits::load($this->unitsToLoad);
        session()->flash('success', __(':count units added.', ['count' => $added]));

        $this->closeLoadModal();
        $this->resetPage();
    }

    public function toggleStatus($id)
    {
        $unit = unit::findOrFail($id);
        $unit->update([
            'status' => $unit->status === 'active' ? 'inactive' : 'active'
        ]);
        session()->flash('success', __('Unit status updated!'));
    }

    public function render()
    {
        $units = unit::when($this->search, fn ($query) => $query->where(function ($query) {
                $query->where('name', 'like', '%' . $this->search . '%')
                    ->orWhere('symbol', 'like', '%' . $this->search . '%');
            }))
            ->when($this->filter === 'parts', fn ($query) => $query->where('allow_decimal', true))
            ->when($this->filter === 'whole', fn ($query) => $query->where('allow_decimal', false))
            ->when($this->filter === 'inactive', fn ($query) => $query->where('status', 'inactive'))
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.owner.items.units', [
            'units' => $units,
            'counts' => [
                'all' => unit::count(),
                'parts' => unit::where('allow_decimal', true)->count(),
                'whole' => unit::where('allow_decimal', false)->count(),
                'inactive' => unit::where('status', 'inactive')->count(),
            ],
            'commonUnits' => $this->showLoadModal ? CommonUnits::missing() : [],
        ]);
    }
}

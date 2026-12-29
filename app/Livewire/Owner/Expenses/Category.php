<?php

namespace App\Livewire\Owner\Expenses;

use App\Support\FriendlyError;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use App\Traits\HasBusinessAccess;
use Illuminate\Support\Facades\Auth;
use App\Models\expense_category;

#[Layout('components.layouts.app-owner')]
class Category extends Component
{
    use HasBusinessAccess, WithPagination;

    public $search = '';
    public $perPage = 25;
    public $selectedBusiness = '';

    // Modal state
    public $showModal = false;
    public $editingId = null;

    // Form fields
    public $name = '';
    public $code = '';
    public $isSubcategory = false;
    public $parent_id = '';
    public $status = 'active';

    // Stats
    public $totalCategories = 0;
    public $parentCount = 0;
    public $subcategoryCount = 0;

    public function mount()
    {
        $firstBusiness = Auth::user()->assignedBusinesses()->active()->first();
        if ($firstBusiness) {
            $this->selectedBusiness = $firstBusiness->id;
        }
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatedSelectedBusiness()
    {
        if ($this->selectedBusiness) {
            $this->authorizeBusiness($this->selectedBusiness);
        }

        $this->resetPage();
        $this->loadStats();
    }

    public function updatedIsSubcategory()
    {
        if (!$this->isSubcategory) {
            $this->parent_id = '';
        }
    }

    public function loadStats()
    {
        if (!$this->selectedBusiness) {
            $this->totalCategories = 0;
            $this->parentCount = 0;
            $this->subcategoryCount = 0;
            return;
        }

        $baseQuery = expense_category::where('business_id', $this->selectedBusiness);
        $this->totalCategories = (clone $baseQuery)->count();
        $this->parentCount = (clone $baseQuery)->parentCategories()->count();
        $this->subcategoryCount = (clone $baseQuery)->subCategories()->count();
    }

    public function openModal()
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->resetForm();
    }

    public function resetForm()
    {
        $this->editingId = null;
        $this->name = '';
        $this->code = '';
        $this->isSubcategory = false;
        $this->parent_id = '';
        $this->status = 'active';
        $this->resetValidation();
    }

    public function edit($id)
    {
        $category = expense_category::whereIn('business_id', $this->getAccessibleBusinessIds())->find($id);
        if ($category) {
            $this->editingId = $id;
            $this->name = $category->name;
            $this->code = $category->code ?? '';
            $this->isSubcategory = !is_null($category->parent_id);
            $this->parent_id = $category->parent_id ?? '';
            $this->status = $category->status;
            $this->showModal = true;
        }
    }

    public function save()
    {
        $this->validate([
            'name' => 'required|min:2',
            'code' => 'nullable|string|max:50',
        ]);

        if (!$this->selectedBusiness) {
            session()->flash('error', __('Please select a business first.'));
            return;
        }

        $this->authorizeBusiness($this->selectedBusiness);

        try {
            $data = [
                'name' => $this->name,
                'code' => $this->code ?: null,
                'parent_id' => $this->isSubcategory && $this->parent_id ? $this->parent_id : null,
                'business_id' => $this->selectedBusiness,
                'status' => $this->status,
            ];

            if ($this->editingId) {
                $category = expense_category::whereIn('business_id', $this->getAccessibleBusinessIds())->find($this->editingId);
                if ($category) {
                    // Prevent setting parent to self or own children
                    if ($this->isSubcategory && $this->parent_id === $this->editingId) {
                        session()->flash('error', __('Category cannot be its own parent.'));
                        return;
                    }
                    $category->update($data);
                    session()->flash('message', __('Category updated successfully.'));
                }
            } else {
                expense_category::create($data);
                session()->flash('message', __('Category added successfully.'));
            }

            $this->closeModal();
            $this->loadStats();
        } catch (\Exception $e) {
            session()->flash('error', __('Error saving category: :error', ['error' => FriendlyError::message($e)]));
        }
    }

    public function delete($id)
    {
        try {
            $category = expense_category::whereIn('business_id', $this->getAccessibleBusinessIds())->find($id);
            if ($category) {
                // Check if has children
                if ($category->children()->count() > 0) {
                    session()->flash('error', __('Cannot delete category with sub-categories. Delete sub-categories first.'));
                    return;
                }
                // Check if has expenses
                if ($category->expenses()->count() > 0) {
                    session()->flash('error', __('Cannot delete category with expenses. Remove or reassign expenses first.'));
                    return;
                }
                $category->delete();
                $this->loadStats();
                session()->flash('message', __('Category deleted successfully.'));
            }
        } catch (\Exception $e) {
            report($e);
            session()->flash('error', __('Cannot delete category. It may have associated records.'));
        }
    }

    public function getParentCategories()
    {
        if (!$this->selectedBusiness) {
            return collect();
        }

        $query = expense_category::where('business_id', $this->selectedBusiness)
            ->parentCategories()
            ->orderBy('name');

        // Exclude current category when editing
        if ($this->editingId) {
            $query->where('id', '!=', $this->editingId);
        }

        return $query->get();
    }

    public function render()
    {
        $this->loadStats();

        $businesses = Auth::user()->assignedBusinesses()->active()->orderBy('name')->get();

        // Get parent categories with their children
        $categories = collect();

        if ($this->selectedBusiness) {
            $parentCategories = expense_category::where('business_id', $this->selectedBusiness)
                ->parentCategories()
                ->when($this->search, function ($q) {
                    $q->where(fn ($query) => $query->where('name', 'like', "%{$this->search}%")
                        ->orWhere('code', 'like', "%{$this->search}%"));
                })
                ->with('children')
                ->orderBy('name')
                ->get();

            // Flatten the hierarchy for display
            foreach ($parentCategories as $parent) {
                $categories->push($parent);
                foreach ($parent->children as $child) {
                    $categories->push($child);
                }
            }

            // Also get orphan subcategories that match search
            if ($this->search) {
                $orphanMatches = expense_category::where('business_id', $this->selectedBusiness)
                    ->subCategories()
                    ->where(function ($q) {
                        $q->where('name', 'like', "%{$this->search}%")
                            ->orWhere('code', 'like', "%{$this->search}%");
                    })
                    ->whereNotIn('id', $categories->pluck('id'))
                    ->get();

                foreach ($orphanMatches as $orphan) {
                    $categories->push($orphan);
                }
            }
        }

        // Manual pagination
        $page = $this->getPage();
        $total = $categories->count();
        $paginatedCategories = $categories->slice(($page - 1) * $this->perPage, $this->perPage)->values();

        return view('livewire.owner.expenses.category', [
            'categories' => $paginatedCategories,
            'businesses' => $businesses,
            'parentCategoriesList' => $this->getParentCategories(),
            'total' => $total,
            'from' => $total > 0 ? (($page - 1) * $this->perPage) + 1 : 0,
            'to' => min($page * $this->perPage, $total),
            'lastPage' => ceil($total / $this->perPage) ?: 1,
            'currentPage' => $page,
        ]);
    }
}

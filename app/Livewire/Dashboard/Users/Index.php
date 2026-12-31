<?php

namespace App\Livewire\Dashboard\Users;

use App\Models\User;
use App\Support\EmailVerification;
use App\Support\UserActivity;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Hash;

class Index extends Component
{
    use WithPagination;

    public $search = '';
    public $statusFilter = '';
    public $showModal = false;
    public $editMode = false;
    public $userId = null;

    public $name = '';
    public $email = '';
    public $password = '';
    public $password_confirmation = '';

    protected $paginationTheme = 'bootstrap';

    protected function rules()
    {
        $rules = [
            'name' => 'required|min:3',
            'email' => 'required|email|unique:users,email,' . $this->userId,
        ];

        if (!$this->editMode || $this->password) {
            $rules['password'] = 'required|min:8|confirmed';
        }

        return $rules;
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    /**
     * Activate an inactive user, or deactivate an active one.
     * A deactivated user is logged out on their next request (EnsureUserIsActive).
     */
    public function toggleStatus($id)
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            session()->flash('error', __('You cannot deactivate your own account.'));
            return;
        }

        $user->update([
            'status' => $user->isActive() ? User::STATUS_INACTIVE : User::STATUS_ACTIVE,
        ]);

        session()->flash('success', $user->isActive() ? __(':name has been activated.', ['name' => $user->name]) : __(':name has been deactivated.', ['name' => $user->name]));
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
        $this->editMode = false;
        $this->userId = null;
        $this->name = '';
        $this->email = '';
        $this->password = '';
        $this->password_confirmation = '';
        $this->resetErrorBag();
    }

    public function edit($id)
    {
        $user = User::findOrFail($id);
        $this->editMode = true;
        $this->userId = $id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->showModal = true;
    }

    public function save()
    {
        $this->validate();

        $data = [
            'name' => $this->name,
            'email' => $this->email,
        ];

        if ($this->password) {
            $data['password'] = Hash::make($this->password);
        }

        if ($this->editMode) {
            $user = User::findOrFail($this->userId);
            $user->update($data);
            session()->flash('success', __('User updated successfully.').EmailVerification::sendIfNew($user));
        } else {
            $user = User::create($data);
            session()->flash('success', __('User created successfully.').EmailVerification::sendIfNew($user));
        }

        $this->closeModal();
    }

    public function delete($id)
    {
        if ($id === auth()->id()) {
            session()->flash('error', __('You cannot delete your own account.'));
            return;
        }

        if (UserActivity::hasActivity($id)) {
            session()->flash('error', __('This user has activity in the system and cannot be deleted. Deactivate them instead.'));
            return;
        }

        User::findOrFail($id)->delete();
        session()->flash('success', __('User deleted successfully.'));
    }

    public function render()
    {
        $users = User::query()
            ->with([
                'ownedBusinesses:id,name,type,owner_id',
                'staffBusinesses:id,name,type',
            ])
            ->when($this->search, function ($q) {
                $q->where(function ($qq) {
                    $qq->where('name', 'like', '%' . $this->search . '%')
                       ->orWhere('email', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        $counts = User::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('livewire.dashboard.users.index', [
            'users' => $users,
            // Users with records in the system can only be deactivated, never deleted.
            'usersWithActivity' => UserActivity::userIdsWithActivity($users->pluck('id'))->flip(),
            'activeCount' => (int) ($counts[User::STATUS_ACTIVE] ?? 0),
            'inactiveCount' => (int) ($counts[User::STATUS_INACTIVE] ?? 0),
        ]);
    }
}

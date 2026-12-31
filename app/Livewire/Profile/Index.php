<?php

namespace App\Livewire\Profile;

use App\Support\EmailVerification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * "My Profile" page shared by every role (admin, owner, staff, customer).
 * The layout follows the signed-in user's role.
 */
class Index extends Component
{
    use WithFileUploads;

    public $name;
    public $email;
    public $phone;
    public $currentPassword = '';
    public $newPassword = '';
    public $newPasswordConfirmation = '';

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $photo;

    public function mount()
    {
        $user = Auth::user();
        $this->name = $user->name;
        $this->email = $user->email;
        $this->phone = $user->phone;
    }

    public function updatedPhoto()
    {
        $this->validateOnly('photo', $this->photoRules());
    }

    protected function photoRules(): array
    {
        return ['photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048'];
    }

    public function savePhoto()
    {
        $this->validate($this->photoRules(), [
            'photo.max' => __('The photo may not be larger than 2 MB.'),
        ]);

        $user = Auth::user();
        $user->replaceAvatar($this->photo);

        $this->reset('photo');
        $this->dispatch('avatar-updated', url: $user->avatar_url);
        session()->flash('photo_success', __('Profile picture updated.'));
    }

    public function removePhoto()
    {
        $user = Auth::user();
        $user->removeAvatar();

        $this->reset('photo');
        $this->dispatch('avatar-updated', url: $user->avatar_url);
        session()->flash('photo_success', __('Profile picture removed.'));
    }

    public function updateProfile()
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . Auth::id(),
            'phone' => 'nullable|string|max:20',
        ]);

        Auth::user()->update([
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
        ]);

        // A new address must be confirmed before the user can go on
        if (Auth::user()->mustVerifyEmailNow()) {
            if (! EmailVerification::send(Auth::user())) {
                session()->flash('error', __('We could not send the email right now. Please try again later.'));
            }

            return redirect()->route('verification.notice');
        }

        session()->flash('success', __('Profile updated successfully!'));
    }

    public function updatePassword()
    {
        $this->validate([
            'currentPassword' => 'required',
            'newPassword' => 'required|min:8|same:newPasswordConfirmation',
        ]);

        if (!Hash::check($this->currentPassword, Auth::user()->password)) {
            $this->addError('currentPassword', __('Current password is incorrect.'));
            return;
        }

        Auth::user()->update([
            'password' => Hash::make($this->newPassword),
        ]);

        $this->reset(['currentPassword', 'newPassword', 'newPasswordConfirmation']);
        session()->flash('password_success', __('Password updated successfully!'));
    }

    protected function layoutForRole(): string
    {
        return match (Auth::user()->role) {
            'admin' => 'components.layouts.app',
            'owner', 'staff' => 'components.layouts.app-owner',
            default => 'components.layouts.app-customer',
        };
    }

    public function render()
    {
        return view('livewire.profile.index', ['user' => Auth::user()])
            ->layout($this->layoutForRole());
    }
}

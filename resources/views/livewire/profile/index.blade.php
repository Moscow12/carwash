<div>
    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    @if(session('password_success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('password_success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">{{ __('My Profile') }}</h3>
    </div>

    <!-- Profile Picture -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            @if(session('photo_success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('photo_success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-4">
                <div class="position-relative flex-shrink-0">
                    @php
                        $previewUrl = null;
                        if ($photo && ! $errors->has('photo')) {
                            try { $previewUrl = $photo->temporaryUrl(); } catch (\Throwable $e) { $previewUrl = null; }
                        }
                    @endphp
                    <img src="{{ $previewUrl ?? $user->avatar_url }}" alt="{{ $user->name }}"
                         class="rounded-circle border" style="width: 96px; height: 96px; object-fit: cover;">
                    <div wire:loading.flex wire:target="photo"
                         class="position-absolute top-0 start-0 w-100 h-100 rounded-circle align-items-center justify-content-center"
                         style="background: rgba(255,255,255,.7);">
                        <span class="spinner-border spinner-border-sm text-primary"></span>
                    </div>
                </div>

                <div class="flex-grow-1">
                    <h5 class="mb-1">{{ __('Profile Picture') }}</h5>
                    <p class="text-secondary small mb-3">{{ __('JPG, PNG or WEBP, up to 2 MB. It appears in the top bar menu.') }}</p>

                    <div class="d-flex flex-wrap gap-2">
                        <label class="btn btn-outline-primary btn-sm mb-0">
                            <i class="ti ti-upload me-1"></i>{{ $user->avatar ? __('Change photo') : __('Choose photo') }}
                            <input type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp" class="d-none">
                        </label>

                        @if($previewUrl)
                            <button type="button" wire:click="savePhoto" wire:loading.attr="disabled" class="btn btn-primary btn-sm">
                                <span wire:loading.remove wire:target="savePhoto"><i class="ti ti-check me-1"></i>{{ __('Save photo') }}</span>
                                <span wire:loading wire:target="savePhoto">{{ __('Saving...') }}</span>
                            </button>
                            <button type="button" wire:click="$set('photo', null)" class="btn btn-light btn-sm">{{ __('Cancel') }}</button>
                        @elseif($user->avatar)
                            <button type="button" wire:click="removePhoto" wire:confirm="{{ __('Remove your profile picture?') }}" class="btn btn-outline-danger btn-sm">
                                <i class="ti ti-trash me-1"></i>{{ __('Remove') }}
                            </button>
                        @endif
                    </div>

                    @error('photo') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Profile Information -->
        <div class="col-md-6 mb-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent">
                    <h5 class="mb-0">{{ __('Profile Information') }}</h5>
                </div>
                <div class="card-body">
                    <form wire:submit="updateProfile">
                        <div class="mb-3">
                            <label class="form-label">{{ __('Name') }}</label>
                            <input type="text" wire:model="name" class="form-control" required>
                            @error('name') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('Email') }}</label>
                            <input type="email" wire:model="email" class="form-control" required>
                            @error('email') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('Phone') }}</label>
                            <input type="text" wire:model="phone" class="form-control">
                            @error('phone') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                        <button type="submit" class="btn btn-primary">{{ __('Update Profile') }}</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Change Password -->
        <div class="col-md-6 mb-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent">
                    <h5 class="mb-0">{{ __('Change Password') }}</h5>
                </div>
                <div class="card-body">
                    <form wire:submit="updatePassword">
                        <div class="mb-3">
                            <label class="form-label">{{ __('Current Password') }}</label>
                            <input type="password" wire:model="currentPassword" class="form-control" required>
                            @error('currentPassword') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('New Password') }}</label>
                            <input type="password" wire:model="newPassword" class="form-control" required>
                            @error('newPassword') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('Confirm New Password') }}</label>
                            <input type="password" wire:model="newPasswordConfirmation" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary">{{ __('Change Password') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @script
    <script>
        $wire.on('avatar-updated', ({ url }) => {
            document.querySelectorAll('[data-user-avatar]').forEach((img) => { img.src = url; });
        });
    </script>
    @endscript
</div>

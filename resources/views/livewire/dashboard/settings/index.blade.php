<div>
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1 fw-bold">{{ __('System Settings') }}</h4>
            <nav aria-label="{{ __('breadcrumb') }}">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" class="text-decoration-none">{{ __('Dashboard') }}</a></li>
                    <li class="breadcrumb-item active">{{ __('Settings') }}</li>
                </ol>
            </nav>
        </div>
    </div>

    @if (session()->has('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="ti ti-check me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="ti ti-alert-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row">
        <!-- Sidebar Tabs -->
        <div class="col-lg-3 mb-4">
            <div class="card">
                <div class="card-body p-0">
                    <div class="nav flex-column nav-pills">
                        <button wire:click="setTab('general')" class="nav-link text-start rounded-0 {{ $activeTab === 'general' ? 'active' : '' }}">
                            <i class="ti ti-settings me-2"></i>{{ __('General Settings') }}
                        </button>
                        <button wire:click="setTab('profile')" class="nav-link text-start rounded-0 {{ $activeTab === 'profile' ? 'active' : '' }}">
                            <i class="ti ti-user me-2"></i>{{ __('Profile Settings') }}
                        </button>
                        <button wire:click="setTab('password')" class="nav-link text-start rounded-0 {{ $activeTab === 'password' ? 'active' : '' }}">
                            <i class="ti ti-lock me-2"></i>{{ __('Change Password') }}
                        </button>
                        <button wire:click="setTab('tools')" class="nav-link text-start rounded-0 {{ $activeTab === 'tools' ? 'active' : '' }}">
                            <i class="ti ti-tool me-2"></i>{{ __('System Tools') }}
                        </button>
                        <button wire:click="setTab('payment_gateway')" class="nav-link text-start rounded-0 {{ $activeTab === 'payment_gateway' ? 'active' : '' }}">
                            <i class="ti ti-credit-card me-2"></i>{{ __('Payment Gateway') }}
                        </button>
                        <button wire:click="setTab('sms')" class="nav-link text-start rounded-0 {{ $activeTab === 'sms' ? 'active' : '' }}">
                            <i class="ti ti-message me-2"></i>{{ __('SMS Settings') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Content -->
        <div class="col-lg-9">
            <!-- General Settings -->
            @if ($activeTab === 'general')
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">{{ __('General Settings') }}</h5>
                    </div>
                    <div class="card-body">
                        <form wire:submit.prevent="saveGeneral">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Site Name') }}</label>
                                    <input type="text" wire:model="siteName" maxlength="50" placeholder="{{ config('app.name') }}" class="form-control @error('siteName') is-invalid @enderror">
                                    @error('siteName')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Site Email') }}</label>
                                    <input type="email" wire:model="siteEmail" class="form-control @error('siteEmail') is-invalid @enderror">
                                    @error('siteEmail')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Site Phone') }}</label>
                                    <input type="text" wire:model="sitePhone" class="form-control @error('sitePhone') is-invalid @enderror">
                                    @error('sitePhone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Site Address') }}</label>
                                    <input type="text" wire:model="siteAddress" class="form-control @error('siteAddress') is-invalid @enderror">
                                    @error('siteAddress')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary">
                                        <span wire:loading.remove wire:target="saveGeneral">
                                            <i class="ti ti-device-floppy me-1"></i>{{ __('Save Changes') }}
                                        </span>
                                        <span wire:loading wire:target="saveGeneral">{{ __('Saving...') }}</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            <!-- Profile Settings -->
            @if ($activeTab === 'profile')
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">{{ __('Profile Settings') }}</h5>
                    </div>
                    <div class="card-body">
                        <form wire:submit.prevent="saveProfile">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Full Name') }}</label>
                                    <input type="text" wire:model="name" class="form-control @error('name') is-invalid @enderror">
                                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Email Address') }}</label>
                                    <input type="email" wire:model="email" class="form-control @error('email') is-invalid @enderror">
                                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary">
                                        <span wire:loading.remove wire:target="saveProfile">
                                            <i class="ti ti-device-floppy me-1"></i>{{ __('Update Profile') }}
                                        </span>
                                        <span wire:loading wire:target="saveProfile">{{ __('Saving...') }}</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            <!-- Change Password -->
            @if ($activeTab === 'password')
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">{{ __('Change Password') }}</h5>
                    </div>
                    <div class="card-body">
                        <form wire:submit.prevent="changePassword">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label">{{ __('Current Password') }}</label>
                                    <input type="password" wire:model="current_password" class="form-control @error('current_password') is-invalid @enderror">
                                    @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('New Password') }}</label>
                                    <input type="password" wire:model="new_password" class="form-control @error('new_password') is-invalid @enderror">
                                    @error('new_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Confirm New Password') }}</label>
                                    <input type="password" wire:model="new_password_confirmation" class="form-control">
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary">
                                        <span wire:loading.remove wire:target="changePassword">
                                            <i class="ti ti-lock me-1"></i>{{ __('Change Password') }}
                                        </span>
                                        <span wire:loading wire:target="changePassword">{{ __('Changing...') }}</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            <!-- System Tools -->
            @if ($activeTab === 'tools')
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">{{ __('System Tools') }}</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <!-- Log Viewer -->
                            <div class="col-md-6">
                                <div class="card border">
                                    <div class="card-body">
                                        <div class="d-flex align-items-start">
                                            <div class="flex-shrink-0">
                                                <div class="avatar avatar-md bg-primary-subtle text-primary rounded">
                                                    <i class="ti ti-file-text fs-4"></i>
                                                </div>
                                            </div>
                                            <div class="flex-grow-1 ms-3">
                                                <h6 class="mb-1">{{ __('Log Viewer') }}</h6>
                                                <p class="text-muted small mb-3">{{ __('View and analyze application logs in real-time') }}</p>
                                                <a href="/log-viewer" target="_blank" class="btn btn-sm btn-outline-primary">
                                                    <i class="ti ti-external-link me-1"></i>{{ __('Open Log Viewer') }}
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Cache Management -->
                            <div class="col-md-6">
                                <div class="card border">
                                    <div class="card-body">
                                        <div class="d-flex align-items-start">
                                            <div class="flex-shrink-0">
                                                <div class="avatar avatar-md bg-info-subtle text-info rounded">
                                                    <i class="ti ti-refresh fs-4"></i>
                                                </div>
                                            </div>
                                            <div class="flex-grow-1 ms-3">
                                                <h6 class="mb-1">{{ __('Cache Management') }}</h6>
                                                <p class="text-muted small mb-3">{{ __('Clear application and configuration cache') }}</p>
                                                <button type="button" wire:click="clearCache" class="btn btn-sm btn-outline-info" wire:confirm="{{ __('Are you sure you want to clear all caches?') }}">
                                                    <span wire:loading.remove wire:target="clearCache">
                                                        <i class="ti ti-refresh me-1"></i>{{ __('Clear Cache') }}
                                                    </span>
                                                    <span wire:loading wire:target="clearCache">
                                                        <span class="spinner-border spinner-border-sm me-1"></span>{{ __('Clearing...') }}
                                                    </span>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Database Backup -->
                            <div class="col-md-6">
                                <div class="card border">
                                    <div class="card-body">
                                        <div class="d-flex align-items-start">
                                            <div class="flex-shrink-0">
                                                <div class="avatar avatar-md bg-success-subtle text-success rounded">
                                                    <i class="ti ti-database fs-4"></i>
                                                </div>
                                            </div>
                                            <div class="flex-grow-1 ms-3">
                                                <h6 class="mb-1">{{ __('Database Backup') }}</h6>
                                                <p class="text-muted small mb-3">{{ __('Create and manage database backups') }}</p>
                                                <button type="button" wire:click="createBackup" class="btn btn-sm btn-outline-success" wire:confirm="{{ __('This will create a database backup. Continue?') }}">
                                                    <span wire:loading.remove wire:target="createBackup">
                                                        <i class="ti ti-download me-1"></i>{{ __('Create Backup') }}
                                                    </span>
                                                    <span wire:loading wire:target="createBackup">
                                                        <span class="spinner-border spinner-border-sm me-1"></span>{{ __('Creating...') }}
                                                    </span>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- System Info -->
                            <div class="col-md-6">
                                <div class="card border">
                                    <div class="card-body">
                                        <div class="d-flex align-items-start">
                                            <div class="flex-shrink-0">
                                                <div class="avatar avatar-md bg-warning-subtle text-warning rounded">
                                                    <i class="ti ti-info-circle fs-4"></i>
                                                </div>
                                            </div>
                                            <div class="flex-grow-1 ms-3">
                                                <h6 class="mb-1">{{ __('System Information') }}</h6>
                                                <p class="text-muted small mb-3">{{ __('View server and application details') }}</p>
                                                <button type="button" wire:click="toggleSystemInfo" class="btn btn-sm btn-outline-warning">
                                                    <i class="ti ti-{{ $showSystemInfo ? 'eye-off' : 'info-circle' }} me-1"></i>
                                                    {{ $showSystemInfo ? __('Hide Info') : __('View Info') }}
                                                </button>
                                            </div>
                                        </div>

                                        @if ($showSystemInfo)
                                            <div class="mt-3 pt-3 border-top">
                                                <table class="table table-sm table-borderless mb-0">
                                                    <tr>
                                                        <td class="text-muted" style="width: 50%;">{{ __('PHP Version') }}</td>
                                                        <td class="fw-semibold">{{ $systemInfo['php_version'] }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td class="text-muted">{{ __('Laravel Version') }}</td>
                                                        <td class="fw-semibold">{{ $systemInfo['laravel_version'] }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td class="text-muted">{{ __('Server Software') }}</td>
                                                        <td class="fw-semibold">{{ $systemInfo['server_software'] }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td class="text-muted">{{ __('Database') }}</td>
                                                        <td class="fw-semibold">{{ $systemInfo['database_type'] }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td class="text-muted">{{ __('Environment') }}</td>
                                                        <td>
                                                            <span class="badge bg-{{ $systemInfo['app_env'] === 'production' ? 'success' : 'warning' }}-subtle text-{{ $systemInfo['app_env'] === 'production' ? 'success' : 'warning' }}">
                                                                {{ __(ucfirst($systemInfo['app_env'])) }}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="text-muted">{{ __('Debug Mode') }}</td>
                                                        <td class="fw-semibold">{{ $systemInfo['app_debug'] }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td class="text-muted">{{ __('Free Disk Space') }}</td>
                                                        <td class="fw-semibold">{{ $systemInfo['disk_free_space'] }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td class="text-muted">{{ __('Memory Limit') }}</td>
                                                        <td class="fw-semibold">{{ $systemInfo['memory_limit'] }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td class="text-muted">{{ __('Max Upload Size') }}</td>
                                                        <td class="fw-semibold">{{ $systemInfo['max_upload_size'] }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td class="text-muted">{{ __('Timezone') }}</td>
                                                        <td class="fw-semibold">{{ $systemInfo['timezone'] }}</td>
                                                    </tr>
                                                </table>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Payment Gateway Settings -->
            @if ($activeTab === 'payment_gateway')
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">{{ __('Payment Gateway (Pesapal)') }}</h5>
                    </div>
                    <div class="card-body">
                        <form wire:submit.prevent="saveGatewaySettings">
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Active Environment') }}</label>
                                    <select wire:model="active_environment" class="form-select @error('active_environment') is-invalid @enderror">
                                        <option value="test">{{ __('Sandbox / Test') }}</option>
                                        <option value="live">{{ __('Live / Production') }}</option>
                                    </select>
                                    @error('active_environment')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('IPN Notification Type') }}</label>
                                    <select wire:model="ipn_notification_type" class="form-select @error('ipn_notification_type') is-invalid @enderror">
                                        <option value="GET">{{ __('GET') }}</option>
                                        <option value="POST">{{ __('POST') }}</option>
                                    </select>
                                    @error('ipn_notification_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="card border h-100">
                                        <div class="card-header bg-transparent">
                                            <strong>{{ __('Sandbox / Test Credentials') }}</strong>
                                        </div>
                                        <div class="card-body">
                                            <div class="mb-3">
                                                <label class="form-label">{{ __('Consumer Key') }}</label>
                                                <input type="text" wire:model="test_consumer_key" class="form-control" autocomplete="off">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">{{ __('Consumer Secret') }}</label>
                                                <input type="password" wire:model="test_consumer_secret" class="form-control" autocomplete="new-password">
                                            </div>
                                            <div class="mb-0">
                                                <label class="form-label">{{ __('Registered IPN ID') }}</label>
                                                <input type="text" value="{{ $test_ipn_id ?: __('Not registered yet') }}" class="form-control" disabled>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card border h-100">
                                        <div class="card-header bg-transparent">
                                            <strong>{{ __('Live / Production Credentials') }}</strong>
                                        </div>
                                        <div class="card-body">
                                            <div class="mb-3">
                                                <label class="form-label">{{ __('Consumer Key') }}</label>
                                                <input type="text" wire:model="live_consumer_key" class="form-control" autocomplete="off">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">{{ __('Consumer Secret') }}</label>
                                                <input type="password" wire:model="live_consumer_secret" class="form-control" autocomplete="new-password">
                                            </div>
                                            <div class="mb-0">
                                                <label class="form-label">{{ __('Registered IPN ID') }}</label>
                                                <input type="text" value="{{ $live_ipn_id ?: __('Not registered yet') }}" class="form-control" disabled>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex gap-2 mt-4">
                                <button type="submit" class="btn btn-primary">
                                    <span wire:loading.remove wire:target="saveGatewaySettings"><i class="ti ti-device-floppy me-1"></i>{{ __('Save Settings') }}</span>
                                    <span wire:loading wire:target="saveGatewaySettings">{{ __('Saving...') }}</span>
                                </button>
                                <button type="button" wire:click="registerIpn" class="btn btn-outline-secondary">
                                    <span wire:loading.remove wire:target="registerIpn"><i class="ti ti-broadcast me-1"></i>{{ __('Register IPN') }}</span>
                                    <span wire:loading wire:target="registerIpn">{{ __('Registering...') }}</span>
                                </button>
                                <button type="button" wire:click="testConnection" class="btn btn-outline-info">
                                    <span wire:loading.remove wire:target="testConnection"><i class="ti ti-plug me-1"></i>{{ __('Test Connection') }}</span>
                                    <span wire:loading wire:target="testConnection">{{ __('Testing...') }}</span>
                                </button>
                            </div>

                            @if ($last_test_connection_at)
                                <div class="mt-3 small {{ $last_test_connection_ok ? 'text-success' : 'text-danger' }}">
                                    <i class="ti ti-{{ $last_test_connection_ok ? 'circle-check' : 'circle-x' }} me-1"></i>
                                    {{ __('Last tested') }} {{ $last_test_connection_at }}: {{ __($last_test_connection_message) }}
                                </div>
                            @endif
                        </form>
                    </div>
                </div>
            @endif

            <!-- SMS Settings -->
            @if ($activeTab === 'sms')
                <livewire:dashboard.settings.sms wire:key="admin-sms-settings" />
            @endif

            <!-- System Info Card -->
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">{{ __('Developer Information') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless mb-0">
                                <tr>
                                    <td class="text-muted ps-0">{{ __('Company') }}</td>
                                    <td class="fw-semibold">{{ __('TechScales Company Limited') }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted ps-0">{{ __('Phone') }}</td>
                                    <td class="fw-semibold">+255 659 811 966</td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless mb-0">
                                <tr>
                                    <td class="text-muted ps-0">{{ __('Email') }}</td>
                                    <td class="fw-semibold">info@techscales.co.tz</td>
                                </tr>
                                <tr>
                                    <td class="text-muted ps-0">{{ __('Location') }}</td>
                                    <td class="fw-semibold">{{ __('Dodoma, Tanzania') }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

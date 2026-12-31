<?php

namespace App\Models;

use App\Support\EmailVerification;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasUuids, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'role',
        'role_id',
        'status',
        'avatar',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'email_verification_optional' => 'boolean',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        // A new address has to be confirmed again, wherever it was changed. Other changes and sign-ins keep the confirmation.
        static::updating(function (User $user) {
            if ($user->isDirty('email') && ! $user->isDirty('email_verified_at')
                && mb_strtolower((string) $user->email) !== mb_strtolower((string) $user->getOriginal('email'))) {
                $user->email_verified_at = null;

                if ($user->email_verification_optional) {
                    $user->email_verification_optional = false;
                }
            }
        });
    }

    /** False for verified users, and for accounts from before email verification, which are only reminded on the dashboard. */
    public function mustVerifyEmailNow(): bool
    {
        return ! $this->hasVerifiedEmail() && ! $this->email_verification_optional;
    }

    /** The address is confirmed with a code, so the framework's own email with a link is never sent. */
    public function sendEmailVerificationNotification(): void
    {
        EmailVerification::send($this);
    }

    /** The first page after signing in, by role. */
    public function dashboardUrl(): string
    {
        return match ($this->role) {
            'admin' => route('admin.dashboard'),
            'owner', 'staff' => route('owner.dashboard'),
            'customer' => route('customer.dashboard'),
            default => route('site.home'),
        };
    }

    /**
     * Get businesses owned by this user
     */
    public function ownedBusinesses(): HasMany
    {
        return $this->hasMany(Business::class, 'owner_id');
    }

    /**
     * Get bookings made by this user (customer)
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'customer_id');
    }

    /**
     * Get customer profiles linked to this user
     */
    public function customerProfiles(): HasMany
    {
        return $this->hasMany(customers::class, 'user_id');
    }

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    public function isActive(): bool
    {
        // The column is NOT NULL with default 'active'; null only means a freshly created model
        // that hasn't been reloaded yet, so it gets the database default.
        return ($this->status ?? self::STATUS_ACTIVE) === self::STATUS_ACTIVE;
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Profile pictures live on the public disk under avatars/; `avatar` holds the relative path.
     */
    public const AVATAR_DISK = 'public';

    /**
     * URL of the profile picture, or an initials badge (inline SVG, no external service) when none is set.
     */
    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar && Storage::disk(self::AVATAR_DISK)->exists($this->avatar)) {
            return Storage::disk(self::AVATAR_DISK)->url($this->avatar);
        }

        $initials = collect(preg_split('/\s+/', trim((string) $this->name)))
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('') ?: '?';

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="96" height="96" viewBox="0 0 96 96">'
            . '<rect width="96" height="96" fill="#624bff"/>'
            . '<text x="50%" y="50%" dy=".35em" text-anchor="middle" fill="#ffffff" '
            . 'font-family="Arial, sans-serif" font-size="38" font-weight="600">'
            . e($initials) . '</text></svg>';

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * Store a new profile picture and delete the previous one.
     */
    public function replaceAvatar(UploadedFile $file): void
    {
        $old = $this->avatar;

        $this->forceFill(['avatar' => $file->store('avatars', self::AVATAR_DISK)])->save();

        if ($old && $old !== $this->avatar) {
            Storage::disk(self::AVATAR_DISK)->delete($old);
        }
    }

    public function removeAvatar(): void
    {
        if ($this->avatar) {
            Storage::disk(self::AVATAR_DISK)->delete($this->avatar);
        }

        $this->forceFill(['avatar' => null])->save();
    }

    /**
     * Check if user is an admin
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Check if user is an owner
     */
    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    public const LANGUAGES = ['en' => 'English', 'sw' => 'Kiswahili'];

    /** The language this user chose, or the app's default. */
    public function preferredLanguage(): string
    {
        return array_key_exists((string) $this->locale, self::LANGUAGES) ? $this->locale : config('app.locale');
    }

    /**
     * Check if user is a customer
     */
    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    /**
     * Check if user is staff
     */
    public function isStaff(): bool
    {
        return $this->role === 'staff';
    }

    /**
     * Check if user has a specific role
     */
    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    /**
     * Get business roles for this user
     */
    public function businessRoles(): HasMany
    {
        return $this->hasMany(UserBusinessRole::class);
    }

    /**
     * Businesses this user is assigned to as staff (active assignments), via user_business_roles.
     */
    public function staffBusinesses(): BelongsToMany
    {
        return $this->belongsToMany(Business::class, 'user_business_roles', 'user_id', 'business_id')
            ->withPivot('is_active')
            ->wherePivot('is_active', true);
    }

    /**
     * All businesses this user belongs to — owned + staff-assigned, de-duplicated.
     * Owned takes priority over staff when the user has both on the same business,
     * so the owned copy (which carries owner_id) survives the dedup.
     * Use after eager-loading `ownedBusinesses` and `staffBusinesses` to avoid N+1.
     */
    public function getBelongsToBusinessesAttribute(): \Illuminate\Support\Collection
    {
        $ownedIds = $this->ownedBusinesses->pluck('id');

        return $this->ownedBusinesses
            ->concat($this->staffBusinesses->reject(fn ($b) => $ownedIds->contains($b->id)))
            ->values();
    }

    /**
     * Distinct module keys this user can access across all their businesses.
     * Admins implicitly get every module.
     */
    public function accessibleModuleKeys(): \Illuminate\Support\Collection
    {
        if ($this->role === 'admin') {
            return \App\Models\Module::where('is_active', true)->pluck('key');
        }

        return $this->assignedBusinesses()
            ->with('modules')
            ->get()
            ->flatMap(fn ($b) => $b->activeModuleKeys())
            ->unique()
            ->values();
    }

    protected ?bool $cachedRentalOnly = null;

    /**
     * True when every module this user's businesses have is Rental (e.g. a landlord-only account).
     * Such users don't get product/stock or people management. Admins never are.
     */
    public function isRentalOnly(): bool
    {
        if ($this->role === 'admin') {
            return false;
        }

        if ($this->cachedRentalOnly !== null) {
            return $this->cachedRentalOnly;
        }

        $keys = $this->accessibleModuleKeys();

        return $this->cachedRentalOnly = $keys->isNotEmpty() && $keys->diff(['rental'])->isEmpty();
    }

    public function canAccessModule(string $key): bool
    {
        return $this->accessibleModuleKeys()->contains($key);
    }

    /**
     * Get businesses this user is assigned to (for staff)
     */
    public function assignedBusinesses()
    {
        // If user is owner, return owned businesses
        if ($this->role === 'owner') {
            return $this->ownedBusinesses();
        }

        // If user is staff, return businesses from user_business_roles
        if ($this->role === 'staff') {
            return Business::whereIn('id', function($query) {
                $query->select('business_id')
                    ->from('user_business_roles')
                    ->where('user_id', $this->id)
                    ->where('is_active', true);
            });
        }

        // For admin or other roles, return all businesses
        return Business::query();
    }

    /**
     * Get the dynamic role assigned to this user
     */
    public function assignedRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    /**
     * Get current business settings for the user
     */
    public function getCurrentBusinessSettings()
    {
        $business = $this->assignedBusinesses()->first();

        if (!$business) {
            return null;
        }

        return CarwashSetting::getForBusiness($business->id);
    }

    /**
     * Permission names granted by this user's active role, loaded once per request.
     *
     * @var \Illuminate\Support\Collection<int, string>|null
     */
    protected ?\Illuminate\Support\Collection $cachedPermissionNames = null;

    /**
     * Check if user has a specific permission.
     * Admins and owners can do everything in their businesses; staff are limited to their active role.
     */
    public function hasPermission(string $permissionName): bool
    {
        if (in_array($this->role, ['admin', 'owner'], true)) {
            return true;
        }

        if ($this->role !== 'staff') {
            return false;
        }

        return $this->permissionNames()->contains($permissionName);
    }

    /**
     * @return \Illuminate\Support\Collection<int, string>
     */
    public function permissionNames(): \Illuminate\Support\Collection
    {
        if ($this->cachedPermissionNames !== null) {
            return $this->cachedPermissionNames;
        }

        $role = $this->role_id ? $this->assignedRole : null;

        return $this->cachedPermissionNames = $role && $role->is_active
            ? $role->permissions()->pluck('name')
            : collect();
    }

    /**
     * Whether the user passes the `can:` middleware on a named route (used to hide menu links).
     * Routes without a `can:` middleware are open to everyone who can reach the route group.
     */
    public function canAccessRoute(string $routeName): bool
    {
        $route = \Illuminate\Support\Facades\Route::getRoutes()->getByName($routeName);

        if (! $route) {
            return false;
        }

        foreach ($route->gatherMiddleware() as $middleware) {
            if ($middleware === 'not-rental-only' && $this->isRentalOnly()) {
                return false;
            }

            if (is_string($middleware) && str_starts_with($middleware, 'can:')) {
                if (! $this->can(explode(',', substr($middleware, 4))[0])) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Get staff profile linked to this user
     */
    public function staffProfile(): HasMany
    {
        return $this->hasMany(staffs::class);
    }

    /**
     * Get payments received by this user
     */
    public function paymentsReceived(): HasMany
    {
        return $this->hasMany(Payment::class, 'received_by');
    }

    /**
     * Get void logs created by this user
     */
    public function voidLogs(): HasMany
    {
        return $this->hasMany(VoidLog::class, 'voided_by');
    }

    /**
     * Landlord profiles this user holds — one per rental business they're
     * registered as a landlord under. A user can own rental properties under
     * multiple management businesses while ALSO owning hotels, restaurants, etc.
     */
    public function landlordProfiles(): HasMany
    {
        return $this->hasMany(Landlord::class, 'user_id');
    }

    /**
     * True if the user is listed as a landlord on any rental business.
     */
    public function isLandlord(): bool
    {
        return $this->landlordProfiles()->exists();
    }
}

<?php

namespace App\Models;

use App\Services\Sms\SmsManager;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** The platform admin's own SMS account and alerts, separate from each business's SMS settings. */
class AdminSmsSetting extends Model
{
    use HasUuids;

    protected $fillable = [
        'enabled',
        'provider',
        'api_key',
        'sender_id',
        'phone',
        'notify_registration',
        'registration_template',
        'notify_expiry',
        'expiry_template',
        'last_sms_at',
        'last_sms_error',
        'expiry_checked_at',
    ];

    protected $hidden = ['api_key'];

    protected $casts = [
        'enabled' => 'boolean',
        'api_key' => 'encrypted',
        'notify_registration' => 'boolean',
        'notify_expiry' => 'boolean',
        'last_sms_at' => 'datetime',
        'expiry_checked_at' => 'datetime',
    ];

    /** There is exactly one settings row for the whole platform. */
    public static function current(): self
    {
        return self::query()->firstOrCreate([], [
            'enabled' => false,
            'notify_registration' => true,
            'notify_expiry' => true,
        ]);
    }

    /** Whether alerts are switched on and fully set up. */
    public function isReady(): bool
    {
        return $this->enabled
            && $this->phone
            && $this->api_key
            && $this->sender_id
            && array_key_exists((string) $this->provider, SmsManager::providers());
    }
}

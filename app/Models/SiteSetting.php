<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** The General Settings of the platform. There is at most one row. */
class SiteSetting extends Model
{
    use HasUuids;

    protected $fillable = ['name', 'email', 'phone', 'address'];

    public static function current(): self
    {
        return self::query()->firstOrNew();
    }

    /** The site name, or APP_NAME when none is set. Every admin page shows it, so a database problem must not break it. */
    public static function siteName(): string
    {
        return rescue(fn () => self::current()->name, report: false) ?: config('app.name');
    }
}

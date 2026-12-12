<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Owners of a rental business are its landlord by default (new businesses get this from
 * Business::ensureOwnerIsLandlord). This gives existing rental businesses the same.
 * Plain queries on purpose, so the migration doesn't depend on how the models change later.
 */
return new class extends Migration
{
    public function up(): void
    {
        $missing = DB::table('businesses')
            ->join('business_modules', 'business_modules.business_id', '=', 'businesses.id')
            ->join('modules', 'modules.id', '=', 'business_modules.module_id')
            ->join('users', 'users.id', '=', 'businesses.owner_id')
            ->where('modules.key', 'rental')
            ->where('business_modules.is_active', true)
            ->whereNull('users.deleted_at')
            ->whereNotExists(fn ($q) => $q->from('landlords')
                ->whereColumn('landlords.business_id', 'businesses.id')
                ->whereColumn('landlords.user_id', 'businesses.owner_id'))
            ->select('businesses.id as business_id', 'users.id as user_id', 'users.name', 'users.phone', 'users.email')
            ->distinct()
            ->get();

        $now = now();

        foreach ($missing as $row) {
            DB::table('landlords')->insert([
                'id' => (string) Str::uuid(),
                'business_id' => $row->business_id,
                'user_id' => $row->user_id,
                'name' => $row->name,
                'phone' => $row->phone ?: '-',
                'email' => $row->email,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Not reversed: the landlord records may have properties and agreements attached by now.
     */
    public function down(): void
    {
    }
};

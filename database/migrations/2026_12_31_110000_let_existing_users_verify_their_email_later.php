<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Accounts from before email verification keep their access; an alert on the dashboard asks them to verify. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('email_verification_optional')->default(false)->after('email_verified_at');
        });

        $this->undoMarkingAsVerified();

        DB::table('users')->whereNull('email_verified_at')->update(['email_verification_optional' => true]);
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('email_verification_optional'));
    }

    /**
     * A first version of this change marked every existing account as verified, all at the same second.
     * Where it was run, those accounts become unverified again; really verified ones have another time.
     */
    private function undoMarkingAsVerified(): void
    {
        $first = DB::table('migrations')->where('migration', '2026_12_31_100000_mark_existing_users_as_verified');

        if (! $first->exists()) {
            return;
        }

        $markedAt = DB::table('users')
            ->where('email_verified_at', '>=', '2026-12-31 00:00:00')
            ->whereColumn('created_at', '<', 'email_verified_at')
            ->groupBy('email_verified_at')
            ->havingRaw('count(*) > 1')
            ->orderByRaw('count(*) desc')
            ->value('email_verified_at');

        if ($markedAt) {
            DB::table('users')->where('email_verified_at', $markedAt)->update(['email_verified_at' => null]);
        }

        // Its file no longer exists
        $first->delete();
    }
};

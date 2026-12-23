<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Which SMS go to tenants, and their texts. See App\Services\Sms\RentalSmsNotifier. */
    public function up(): void
    {
        Schema::table('carwash_settings', function (Blueprint $table) {
            $table->json('rental_sms')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('carwash_settings', function (Blueprint $table) {
            $table->dropColumn('rental_sms');
        });
    }
};

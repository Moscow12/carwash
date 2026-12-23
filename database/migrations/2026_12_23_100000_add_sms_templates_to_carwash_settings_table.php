<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('carwash_settings', function (Blueprint $table) {
            $table->text('sms_sale_template')->nullable()->after('sms_payment_notification');
            $table->text('sms_payment_template')->nullable()->after('sms_sale_template');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('carwash_settings', function (Blueprint $table) {
            $table->dropColumn(['sms_sale_template', 'sms_payment_template']);
        });
    }
};

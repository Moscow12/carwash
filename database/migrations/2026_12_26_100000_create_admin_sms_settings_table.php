<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** SMS alerts to the platform admin. See App\Services\Sms\AdminSmsNotifier. */
    public function up(): void
    {
        Schema::create('admin_sms_settings', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->boolean('enabled')->default(false);
            $table->string('provider')->nullable();
            $table->text('api_key')->nullable();
            $table->string('sender_id')->nullable();
            $table->string('phone', 20)->nullable();

            $table->boolean('notify_registration')->default(true);
            $table->text('registration_template')->nullable();
            $table->boolean('notify_expiry')->default(true);
            $table->text('expiry_template')->nullable();

            $table->timestamp('last_sms_at')->nullable();
            $table->text('last_sms_error')->nullable();
            $table->timestamp('expiry_checked_at')->nullable();
            $table->timestamps();
        });

        Schema::table('business_subscriptions', function (Blueprint $table) {
            $table->timestamp('expiry_notified_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('business_subscriptions', function (Blueprint $table) {
            $table->dropColumn('expiry_notified_at');
        });
        Schema::dropIfExists('admin_sms_settings');
    }
};

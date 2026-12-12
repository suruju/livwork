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
        Schema::table('appointment_payments', function (Blueprint $table) {
            $table->timestamp('reminder_two_days_at')->nullable()->after('scheduled_for');
            $table->timestamp('reminder_one_day_at')->nullable()->after('reminder_two_days_at');
            $table->timestamp('reminder_two_hours_at')->nullable()->after('reminder_one_day_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('appointment_payments', function (Blueprint $table) {
            $table->dropColumn([
                'reminder_two_days_at',
                'reminder_one_day_at',
                'reminder_two_hours_at',
            ]);
        });
    }
};

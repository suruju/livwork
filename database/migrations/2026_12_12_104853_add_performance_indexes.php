<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Composite indexes for the two hottest queries:
     * - the header notification bell (latest unread per user, every page)
     * - the every-minute appointment reminder scan (paid + scheduled range)
     */
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table): void {
            $table->index(['notifiable_type', 'notifiable_id', 'read_at', 'created_at'], 'notifications_bell_index');
        });

        Schema::table('appointment_payments', function (Blueprint $table): void {
            $table->index(['status', 'scheduled_for'], 'appointment_payments_status_scheduled_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table): void {
            $table->dropIndex('notifications_bell_index');
        });

        Schema::table('appointment_payments', function (Blueprint $table): void {
            $table->dropIndex('appointment_payments_status_scheduled_index');
        });
    }
};

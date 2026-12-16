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
        Schema::table('accommodation_reservations', function (Blueprint $table) {
            $table->string('cancellation_request_status', 40)->nullable()->after('host_response');
            $table->text('cancellation_reason')->nullable()->after('cancellation_request_status');
            $table->timestamp('cancellation_requested_at')->nullable()->after('cancellation_reason');
            $table->foreignId('cancellation_requested_by')->nullable()->after('cancellation_requested_at')
                ->constrained('users')->nullOnDelete();
            $table->text('cancellation_admin_note')->nullable()->after('cancellation_requested_by');
            $table->timestamp('cancellation_seeker_confirmed_at')->nullable()->after('cancellation_admin_note');
            $table->timestamp('cancellation_reviewed_at')->nullable()->after('cancellation_seeker_confirmed_at');
            $table->foreignId('cancellation_reviewed_by')->nullable()->after('cancellation_reviewed_at')
                ->constrained('users')->nullOnDelete();

            $table->index('cancellation_request_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('accommodation_reservations', function (Blueprint $table) {
            $table->dropForeign(['cancellation_requested_by']);
            $table->dropForeign(['cancellation_reviewed_by']);
            $table->dropIndex(['accommodation_reservations_cancellation_request_status_index']);
            $table->dropColumn([
                'cancellation_request_status',
                'cancellation_reason',
                'cancellation_requested_at',
                'cancellation_requested_by',
                'cancellation_admin_note',
                'cancellation_seeker_confirmed_at',
                'cancellation_reviewed_at',
                'cancellation_reviewed_by',
            ]);
        });
    }
};

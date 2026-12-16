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
            $table->foreignId('refunded_by')
                ->nullable()
                ->after('refund_reference')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('appointment_payments', function (Blueprint $table) {
            $table->dropForeign(['refunded_by']);
            $table->dropColumn('refunded_by');
        });
    }
};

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
            $table->string('capture_reference')->nullable()->after('gateway_reference');
            $table->string('refund_reference')->nullable();
            $table->timestamp('refunded_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('appointment_payments', function (Blueprint $table) {
            $table->dropColumn(['capture_reference', 'refund_reference', 'refunded_at']);
        });
    }
};

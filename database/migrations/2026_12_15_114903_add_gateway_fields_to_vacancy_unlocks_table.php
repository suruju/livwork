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
        Schema::table('vacancy_unlocks', function (Blueprint $table) {
            $table->string('gateway', 20)->nullable()->after('currency');
            $table->string('gateway_mode', 20)->nullable()->after('gateway');
            $table->string('gateway_reference')->nullable()->after('payment_reference');
            $table->string('capture_reference')->nullable()->after('gateway_reference');
            $table->string('refund_reference')->nullable()->after('capture_reference');
            $table->string('prn')->nullable()->after('refund_reference');

            $table->index('gateway_reference');
            $table->index('prn');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vacancy_unlocks', function (Blueprint $table) {
            $table->dropIndex(['gateway_reference']);
            $table->dropIndex(['prn']);
            $table->dropColumn([
                'gateway',
                'gateway_mode',
                'gateway_reference',
                'capture_reference',
                'refund_reference',
                'prn',
            ]);
        });
    }
};

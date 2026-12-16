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
        Schema::create('accommodation_reservation_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('accommodation_reservation_id')->unique('acc_res_payments_reservation_unique');
            $table->foreign('accommodation_reservation_id', 'acc_res_payments_reservation_fk')
                ->references('id')->on('accommodation_reservations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount_minor');
            $table->unsignedInteger('host_release_minor');
            $table->string('currency', 3)->default('USD');
            $table->string('gateway', 20)->nullable();
            $table->string('gateway_mode', 20)->nullable();
            $table->string('status', 30)->default('pending_checkout');
            $table->string('gateway_reference')->nullable();
            $table->string('capture_reference')->nullable();
            $table->string('refund_reference')->nullable();
            $table->string('prn')->nullable();
            $table->string('checkout_url')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('arrived_at')->nullable();
            $table->timestamp('disputed_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->foreignId('released_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('refunded_at')->nullable();
            $table->foreignId('refunded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('forfeited_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'expires_at']);
            $table->index('gateway_reference');
            $table->index('prn');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('accommodation_reservation_payments');
    }
};

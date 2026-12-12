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
        Schema::dropIfExists('appointment_payments');

        Schema::create('appointment_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vacancy_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('notification_id')->index();
            $table->unsignedInteger('amount_minor')->default(10000);
            $table->unsignedInteger('refundable_minor')->default(6500);
            $table->unsignedInteger('non_refundable_minor')->default(3500);
            $table->char('currency', 3)->default('USD');
            $table->string('gateway', 20);
            $table->string('gateway_mode', 20)->default('demo');
            $table->string('status', 20)->default('pending');
            $table->string('gateway_reference')->nullable()->index();
            $table->string('prn')->nullable()->unique();
            $table->timestamp('scheduled_for')->nullable();
            $table->timestamp('agreed_to_terms_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->unique(['meeting_request_id', 'student_profile_id'], 'appts_mr_profile_unique');
            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('appointment_payments');
    }
};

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
        Schema::create('housing_inquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_profile_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('pending');
            $table->text('message');
            $table->date('move_in_date');
            $table->unsignedTinyInteger('stay_months')->default(1);
            $table->unsignedTinyInteger('guests')->default(1);
            $table->text('host_response')->nullable();
            $table->timestamp('status_updated_at')->nullable();
            $table->timestamps();

            $table->unique(['property_id', 'student_profile_id']);
            $table->index(['student_profile_id', 'status']);
            $table->index(['property_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('housing_inquiries');
    }
};

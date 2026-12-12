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
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vacancy_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_profile_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('submitted');
            $table->text('cover_letter')->nullable();
            $table->timestamp('status_updated_at')->nullable();
            $table->timestamps();

            $table->unique(['vacancy_id', 'student_profile_id']);
            $table->index(['student_profile_id', 'status']);
            $table->index(['vacancy_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};

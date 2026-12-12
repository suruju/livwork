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
        Schema::create('vacancies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('title', 140);
            $table->string('slug', 180)->unique();
            $table->string('summary', 280);
            $table->text('description');
            $table->text('responsibilities')->nullable();
            $table->text('requirements')->nullable();
            $table->text('benefits')->nullable();
            $table->string('application_url')->nullable();
            $table->string('employment_type', 30);
            $table->string('workplace_type', 30);
            $table->string('city', 80);
            $table->string('country', 80);
            $table->unsignedInteger('salary_min')->nullable();
            $table->unsignedInteger('salary_max')->nullable();
            $table->string('salary_currency', 3)->default('GBP');
            $table->string('salary_period', 20)->default('year');
            $table->unsignedTinyInteger('hours_per_week')->nullable();
            $table->date('start_date')->nullable();
            $table->date('application_deadline')->nullable();
            $table->unsignedTinyInteger('positions_available')->default(1);
            $table->json('required_skills')->nullable();
            $table->json('preferred_skills')->nullable();
            $table->string('min_study_level', 30)->nullable();
            $table->string('experience_level', 20)->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'published_at']);
            $table->index(['city', 'employment_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vacancies');
    }
};

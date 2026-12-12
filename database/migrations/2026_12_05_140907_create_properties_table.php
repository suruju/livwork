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
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('host_profile_id')->constrained()->cascadeOnDelete();
            $table->string('title', 140);
            $table->string('slug', 180)->unique();
            $table->string('summary', 280);
            $table->text('description');
            $table->string('property_type', 30);
            $table->string('room_type', 30);
            $table->string('city', 80);
            $table->string('country', 80);
            $table->string('address_area', 120)->nullable();
            $table->unsignedInteger('monthly_rent');
            $table->string('currency', 3)->default('GBP');
            $table->boolean('bills_included')->default(false);
            $table->unsignedInteger('deposit')->nullable();
            $table->date('available_from');
            $table->unsignedTinyInteger('minimum_stay_months')->default(1);
            $table->unsignedTinyInteger('bedrooms')->nullable();
            $table->unsignedTinyInteger('bathrooms')->nullable();
            $table->unsignedTinyInteger('max_guests')->default(1);
            $table->json('amenities')->nullable();
            $table->text('house_rules')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'published_at']);
            $table->index(['city', 'property_type']);
            $table->index('monthly_rent');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};

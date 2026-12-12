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
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->unsignedInteger('expected_salary_min')->nullable()->after('currency');
            $table->unsignedInteger('expected_salary_max')->nullable()->after('expected_salary_min');
            $table->string('expected_salary_currency', 3)->default('GBP')->after('expected_salary_max');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'expected_salary_min',
                'expected_salary_max',
                'expected_salary_currency',
            ]);
        });
    }
};

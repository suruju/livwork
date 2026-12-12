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
        Schema::table('vacancies', function (Blueprint $table) {
            $table->foreignId('preview_student_profile_id')
                ->nullable()
                ->after('status')
                ->constrained('student_profiles')
                ->nullOnDelete();
            $table->timestamp('preview_locked_at')->nullable()->after('preview_student_profile_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vacancies', function (Blueprint $table) {
            $table->dropConstrainedForeignId('preview_student_profile_id');
            $table->dropColumn('preview_locked_at');
        });
    }
};

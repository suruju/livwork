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
            $table->json('preview_applicant_profile_ids')->nullable()->after('preview_locked_at');
            $table->timestamp('preview_applicant_locked_at')->nullable()->after('preview_applicant_profile_ids');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vacancies', function (Blueprint $table) {
            $table->dropColumn(['preview_applicant_profile_ids', 'preview_applicant_locked_at']);
        });
    }
};

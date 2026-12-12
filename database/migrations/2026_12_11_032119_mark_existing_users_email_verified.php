<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Accounts created before email verification was enforced are treated as
     * verified so nobody is locked out by this change. New registrations
     * start unverified and must click the verification link first.
     */
    public function up(): void
    {
        DB::table('users')
            ->whereNull('email_verified_at')
            ->update(['email_verified_at' => now()]);
    }

    /**
     * Reverse the migrations.
     *
     * Existing rows cannot be told apart from originally verified rows,
     * so there is nothing safe to undo.
     */
    public function down(): void
    {
        //
    }
};

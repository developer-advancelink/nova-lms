<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A third kind of admin: one that runs both departments.
 *
 * Until now an admin's reach was read off `department` alone — a value meant
 * that department, null meant the system. Two columns' worth of meaning in
 * one, and no way at all to say "both departments", which is why this column
 * exists rather than another sentinel value in `department`.
 *
 * `admin_scope` says what kind of admin someone is; `department` keeps its
 * original meaning for everyone and is read for an admin only when the scope
 * is 'department'. Null for every non-admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('admin_scope')->nullable()->after('department');
        });

        // Existing admins keep exactly the reach they already had.
        DB::table('users')->where('role', 'admin')->whereNull('department')
            ->update(['admin_scope' => 'system']);

        DB::table('users')->where('role', 'admin')->whereNotNull('department')
            ->update(['admin_scope' => 'department']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('admin_scope');
        });
    }
};

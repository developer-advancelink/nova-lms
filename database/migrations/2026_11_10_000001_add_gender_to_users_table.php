<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which of the two portraits an account shows.
 *
 * Nullable, and every screen is expected to cope with it being null — an
 * account with no value keeps the drawn placeholder. That is what lets this
 * ship without backfilling anyone the admin has not classified, and what
 * stops a new account being broken the moment it is created.
 *
 * A plain string rather than a database enum: SQLite rewrites the whole
 * table to alter a CHECK constraint, and App\Enums\Gender plus the form
 * request already hold the allow-list in one place each.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('gender')->nullable()->after('department');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('gender');
        });
    }
};

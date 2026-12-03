<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Let a department be something other than SPT or PE.
 *
 * users.department and courses.department were declared as enum('SPT','PE'),
 * which on SQLite is a CHECK constraint and on MySQL a column type. Moving
 * the set of departments into a table achieved nothing while the columns
 * themselves still refused every other value — the first institution with a
 * School of Engineering got an integrity constraint violation from the
 * seeder, which is how this was found.
 *
 * Now a plain string. What may go in it is decided by the departments table
 * and enforced where it was already being enforced: the admin form's
 * allow-list comes from AdminDirectory, and the form requests validate
 * against it, so a hand-posted department still fails. That was always the
 * real guard — the column type was a second, much blunter one that could
 * only ever encode the first customer's two departments.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('department')->nullable()->change();
        });

        Schema::table('courses', function (Blueprint $table) {
            // Stays NOT NULL: every module belongs to a department, which is
            // what Course::scopeVisibleTo() relies on to scope anything.
            $table->string('department')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        // Deliberately not restoring the enum. Reinstating it would fail on
        // any database that has since gained a third department, and would
        // fail in a way that loses data rather than refusing cleanly.
    }
};

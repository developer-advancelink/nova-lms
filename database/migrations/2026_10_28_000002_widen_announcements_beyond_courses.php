<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Announcements that are not about a course.
 *
 * Until now every announcement belonged to one, because only lecturers could
 * post and a lecturer only has courses to post about. Admins need the two
 * wider audiences: a department ("SPT exams move to the 3rd week") and the
 * whole system ("NOVA is down for maintenance on Sunday").
 *
 * Rather than a `scope` column that could disagree with the foreign keys, the
 * audience is read off what is set — there is exactly one way to express each:
 *
 *   course_id set                  that course's students and lecturer
 *   course_id null, department set everyone in that department
 *   both null                      everyone
 *
 * Announcement::scopeVisibleTo() is the one place that turns those three into
 * "may this person read it".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->foreignId('course_id')->nullable()->change();
            $table->string('department')->nullable()->after('course_id');

            // Every read filters on one or both of these.
            $table->index(['course_id', 'department']);
        });
    }

    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->dropIndex(['course_id', 'department']);
            $table->dropColumn('department');
        });

        // Rows with no course cannot be represented once the column is
        // required again, so they go rather than block the rollback.
        \Illuminate\Support\Facades\DB::table('announcements')->whereNull('course_id')->delete();

        Schema::table('announcements', function (Blueprint $table) {
            $table->foreignId('course_id')->nullable(false)->change();
        });
    }
};

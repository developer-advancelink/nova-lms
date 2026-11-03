<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Narrowing an announcement to staff or to students.
 *
 * `department` already says which department hears a notice, but not who in
 * it, so a department admin and the admin overseeing both departments were
 * posting into one undifferentiated channel: a student could get two notices
 * that looked identical from two different authorities, and a "lecturers:
 * marks due Friday" notice landed on students.
 *
 * This is the second dimension. Null means what every existing row means —
 * everyone the audience already covers — so nothing needs backfilling.
 *
 * Deliberately NOT tied to who posted it. Reach belongs to the admin's scope;
 * who a given message is for belongs to the message. The overseeing admin
 * still needs to address students sometimes, and a department admin still
 * needs a staff-only channel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            // 'staff' or 'student'; null is no restriction. See App\Enums\AudienceRole.
            $table->string('audience_role')->nullable()->after('department');
        });
    }

    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->dropColumn('audience_role');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the numeric half of a grade.
 *
 * Until now a submission stored only `grade` — a free-text letter like 'A-'
 * with nothing behind it, so there was no way for a lecturer to check how a
 * grade was arrived at.
 *
 * `max_score` is snapshotted per submission rather than always read from
 * assignments.total_marks: if a lecturer later changes an assignment's total,
 * already-marked work keeps the denominator it was actually marked against,
 * which is the point of having this for validation.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->decimal('score', 6, 2)->nullable()->after('user_id');
            $table->decimal('max_score', 6, 2)->nullable()->after('score');
        });
    }

    public function down(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->dropColumn(['score', 'max_score']);
        });
    }
};

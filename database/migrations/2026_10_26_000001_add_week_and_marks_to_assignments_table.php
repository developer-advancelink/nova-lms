<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gives assignments a teaching week and a marks total.
 *
 * `week` lets assignments sort into the same week blocks as course materials,
 * which already carry one — the modules tab groups by week and assignments were
 * previously stranded outside that grouping.
 *
 * `total_marks` is what a submission's score is out of. Nullable rather than
 * defaulted to 100, so an ungraded-by-marks assignment stays distinguishable
 * from one genuinely marked out of 100.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            // String to match course_materials.week, which is also a string —
            // weeks are labels ("1", "2", "Reading week"), not arithmetic.
            $table->string('week')->nullable()->after('description');
            $table->unsignedInteger('total_marks')->nullable()->after('week');
        });
    }

    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropColumn(['week', 'total_marks']);
        });
    }
};

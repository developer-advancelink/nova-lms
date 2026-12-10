<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The counsellor, and the plan they draw up.
 *
 * `is_counsellor` rather than a fourth role, for the reason the User model
 * already gives about admins: role is compared to raw strings in the
 * layouts, sidebar, footer, middleware and route closures, so a new value
 * would make every `=== 'lecturer'` silently false on the one account that
 * needs those screens most. A counsellor is a lecturer whose reach over
 * profiling is the whole caseload rather than their own roster.
 *
 * One plan per person. `needs` is the counsellor's own structured
 * assessment, `programmes` the draft that follows from it, and `approved_at`
 * the line between a suggestion and a plan. Nothing starts until a person
 * signs it, which is why the approver is recorded by id and not as a flag.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_counsellor')->default(false)->after('role');
        });

        Schema::create('rehabilitation_plans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->unique()
                ->constrained()
                ->cascadeOnDelete();

            // need key => 'High' | 'Moderate' | 'Low'
            $table->json('needs')->nullable();

            // The programmes the needs produced, each with the reason it is
            // there. Stored rather than re-derived, because a plan has to
            // still say why it was drawn up this way after the needs behind
            // it have been revised.
            $table->json('programmes')->nullable();

            $table->foreignId('drafted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('drafted_at')->nullable();

            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rehabilitation_plans');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_counsellor');
        });
    }
};

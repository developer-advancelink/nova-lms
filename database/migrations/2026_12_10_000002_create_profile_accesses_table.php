<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who read whose psychological profile, and when.
 *
 * Until now a counsellor could read every profile in the institution and
 * leave no trace. In a custodial setting that is the first thing an
 * inspection asks about, and the answer "we do not know" is not one the
 * institution can give about its own most sensitive record.
 *
 * Append-only by intent: nothing in the application updates or deletes a
 * row here, and an access log that can be tidied is not a log. Rows go when
 * the subject's account does, which is the one deletion that should take
 * them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profile_accesses', function (Blueprint $table) {
            $table->id();

            // Whose profile was read.
            $table->foreignId('subject_id')->constrained('users')->cascadeOnDelete();

            // Who read it. Kept if that account is later removed, because
            // "deleted user read this" is still the honest answer.
            $table->foreignId('reader_id')->nullable()->constrained('users')->nullOnDelete();

            // What they opened: the profile itself, or the plan drawn from it.
            $table->string('context', 32);

            $table->timestamp('created_at')->nullable();

            $table->index(['subject_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_accesses');
    }
};

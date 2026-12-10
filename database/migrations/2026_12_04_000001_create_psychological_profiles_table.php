<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per person, holding what they answered and nothing derived.
 *
 * No scores are stored. The cut-offs that turn answers into bands are a
 * screening judgement that will change once there are enough profiles to
 * compare against local norms, and a stored score would freeze today's
 * judgement into every profile ever taken. App\Support\Profiling\Reading
 * derives it on the way out instead.
 *
 * `deferred_at` is as much a part of the record as `completed_at`. Saying no
 * is allowed, and a row that only records completions cannot tell "asked and
 * declined" apart from "never asked", which is the difference between a
 * counsellor raising it at the next session and nobody raising it at all.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('psychological_profiles', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->unique()
                ->constrained()
                ->cascadeOnDelete();

            // Statement number => 1-5, or the string 'skip'. Partial while
            // the questionnaire is in progress: each part is saved as it is
            // finished, so nobody loses a session to a closed tab.
            $table->json('answers')->nullable();

            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('deferred_at')->nullable();

            // Wall-clock seconds across the whole sitting, which is one of
            // the reliability checks: answers given faster than the
            // statements can be read are not answers to them.
            $table->unsignedInteger('seconds_taken')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('psychological_profiles');
    }
};

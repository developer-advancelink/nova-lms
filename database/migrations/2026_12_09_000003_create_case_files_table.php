<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What the institution already knows about someone, before they answer anything.
 *
 * The profile is a screening aid and says so everywhere; the thing it is a
 * screening aid *to* is this. A counsellor reads the two side by side, and
 * where they disagree the file wins — that rule is written on the review
 * screen and means nothing unless the file is actually there to read.
 *
 * Every column is nullable. A record that insists on an offence before it
 * will hold anything cannot describe somebody mid-remand, and a half-known
 * file is the normal case rather than the exception.
 *
 * Separate from users because it is a different kind of fact with a
 * different audience: a name and an email are the person's own and show on
 * their profile page, while none of this does.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('case_files', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();

            $table->string('offence')->nullable();
            $table->string('plea')->nullable();
            $table->string('previous_convictions')->nullable();
            $table->string('sentence')->nullable();
            $table->string('expected_release')->nullable();
            $table->string('education')->nullable();
            $table->string('reading_level')->nullable();
            $table->string('family')->nullable();
            $table->string('mental_health')->nullable();

            // Set by the assessment the institution already runs. The
            // psychological profile never writes here: it does not change a
            // risk level, which is the promise made on every screen.
            $table->string('risk_level')->nullable();

            $table->string('release_district')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_files');
    }
};

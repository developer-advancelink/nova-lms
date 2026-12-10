<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What the person said about their own result.
 *
 * Their results page has been promising this since the feature shipped —
 * "if something here is wrong, say so and it gets written down next to the
 * result" — with nowhere to write it. A right to contest an assessment that
 * the system advertises and cannot record is worse than not offering it:
 * the people it is offered to are the least able to insist.
 *
 * Recorded by the counsellor rather than typed by the participant. The
 * promise is that saying so to a person has an effect, and the sitting this
 * attaches to is already closed to editing — letting the subject write into
 * it directly would reopen the record of what they answered on the day.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('psychological_profiles', function (Blueprint $table) {
            $table->text('participant_note')->nullable()->after('seconds_taken');
            $table->foreignId('noted_by')->nullable()->after('participant_note')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('noted_at')->nullable()->after('noted_by');
        });
    }

    public function down(): void
    {
        Schema::table('psychological_profiles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('noted_by');
            $table->dropColumn(['participant_note', 'noted_at']);
        });
    }
};

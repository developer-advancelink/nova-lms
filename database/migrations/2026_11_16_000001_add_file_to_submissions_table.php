<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What a student actually handed in.
 *
 * Until now a submission row recorded only that work had arrived, and the
 * mark it was given; the work itself was handed over some other way and
 * NOVA never saw it. Both columns are nullable, deliberately: every row
 * that already exists was created without a file, and a lecturer may still
 * record a mark for work collected in person.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            // Where it sits on the 'public' disk, under a random name.
            $table->string('file_url')->nullable()->after('user_id');

            // What the student called it. The stored name is random on
            // purpose, so this is the only record of the one they chose,
            // and it is what the download is served as.
            $table->string('original_name')->nullable()->after('file_url');
        });
    }

    public function down(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->dropColumn(['file_url', 'original_name']);
        });
    }
};

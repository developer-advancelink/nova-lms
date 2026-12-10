<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When this person last opened the bell.
 *
 * One timestamp rather than a read flag per alert, because alerts are
 * derived rather than stored — there is no row to mark. The dot means
 * "something has happened since you last looked", which is what a bell is
 * for; an inbox of individually dismissible items is a different feature
 * and would need the events written down as they happen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('alerts_seen_at')->nullable()->after('is_counsellor');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('alerts_seen_at');
        });
    }
};

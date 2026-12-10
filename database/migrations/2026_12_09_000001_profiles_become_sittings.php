<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One row per sitting, not one per person.
 *
 * The results page told everybody "you answer the same questions again in
 * six months, so you can see what has changed", and the unique index on
 * user_id meant the second sitting overwrote the first — so there was never
 * anything to compare, and the promise could not be kept.
 *
 * Comparing two sittings is most of what an instrument like this is for. A
 * single reading says where somebody is against fixed cut-offs that will be
 * wrong for this population until there are enough of them to build local
 * norms; two readings of the same person say which way they are going, and
 * that is true whatever the cut-offs turn out to be.
 *
 * `round` is kept rather than derived from the dates, because it is what
 * the screens say out loud — "second sitting", "first reassessment" — and
 * counting rows to work that out would quietly renumber everybody's history
 * the first time a sitting is deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('psychological_profiles', function (Blueprint $table) {
            $table->dropUnique('psychological_profiles_user_id_unique');
        });

        Schema::table('psychological_profiles', function (Blueprint $table) {
            $table->unsignedSmallInteger('round')->default(1)->after('user_id');

            // The query every screen makes: this person's sittings, newest
            // first.
            $table->index(['user_id', 'id'], 'psychological_profiles_user_id_id_index');
        });

        // Everything that exists today is somebody's first.
        DB::table('psychological_profiles')->update(['round' => 1]);
    }

    public function down(): void
    {
        // Only the first sitting can survive a unique index, so the rest go.
        // Irreversible in substance, which is the point of saying so here
        // rather than letting a rollback look clean.
        DB::table('psychological_profiles')
            ->whereNotIn('id', function ($query) {
                $query->selectRaw('MIN(id)')
                    ->from('psychological_profiles')
                    ->groupBy('user_id');
            })
            ->delete();

        Schema::table('psychological_profiles', function (Blueprint $table) {
            $table->dropIndex('psychological_profiles_user_id_id_index');
            $table->dropColumn('round');
            $table->unique('user_id');
        });
    }
};

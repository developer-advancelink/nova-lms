<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Departments become rows.
 *
 * They were two cases of an enum, which is right for an app serving one
 * ministry with exactly SPT and PE, and wrong for one sold to institutions
 * that will each have their own and a different number of them.
 *
 * `users.department` and `courses.department` deliberately keep holding the
 * CODE as a plain string rather than becoming foreign keys. Those columns are
 * compared to raw strings in the middleware, the query scopes and the views —
 * see the note on App\Models\User — so pointing them at an id would mean
 * rewriting the department boundary itself, which is the one part of this app
 * that must not be disturbed casually. The code is the identifier; this table
 * gives it a name, an accent and an order.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();

            // What users.department and courses.department already store.
            $table->string('code')->unique();
            $table->string('name');

            // A key into the fixed palette in App\Models\Department, not a
            // colour: Tailwind generates classes it can see written out, so a
            // class built from a database value at runtime would never exist
            // in the stylesheet.
            $table->string('accent')->default('slate');

            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index('position');
        });

        $this->backfillFromExistingData();
    }

    /**
     * Create a row for every department code already in use.
     *
     * Without this, an existing database comes out of the migration with
     * accounts and modules pointing at departments that have no row, so
     * every pill renders blank and every department-scoped form offers an
     * empty list. Derived from the data rather than hardcoded, so it does
     * the right thing on a deployment whose codes are not SPT and PE.
     *
     * A fresh database has no rows to read and gets nothing here; it is
     * DepartmentSeeder that gives it the starting set.
     */
    private function backfillFromExistingData(): void
    {
        // Names and accents for the codes this app shipped with, in the order
        // the enum listed them. Anything else is named after its own code,
        // which is honest — a migration cannot invent a department's full
        // name — and an admin can correct it afterwards.
        $known = [
            'SPT' => ['Sekolah Pertukangan Tentera (SPT)', 'sky'],
            'PE' => ['Pusat Evolusi (PE)', 'emerald'],
        ];

        $found = collect()
            ->merge(DB::table('users')->whereNotNull('department')->distinct()->pluck('department'))
            ->merge(DB::table('courses')->whereNotNull('department')->distinct()->pluck('department'))
            ->filter()
            ->unique();

        // Known codes keep their familiar order; anything else follows,
        // alphabetically. Sorting the whole lot by code would have put PE
        // ahead of SPT and quietly reordered every screen that lists them.
        $codes = collect(array_keys($known))
            ->filter(fn (string $code) => $found->contains($code))
            ->merge($found->reject(fn (string $code) => isset($known[$code]))->sort())
            ->values();

        foreach ($codes as $position => $code) {
            [$name, $accent] = $known[$code] ?? [$code, 'slate'];

            DB::table('departments')->insert([
                'code' => $code,
                'name' => $name,
                'accent' => $accent,
                'position' => $position,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('departments');
    }
};

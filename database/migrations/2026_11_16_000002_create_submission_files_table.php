<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A submission becomes a set of files rather than one.
 *
 * Real coursework arrives in pieces — a report and its appendix, a drawing
 * and the photographs of the thing it describes — and the single file_url
 * column meant the second piece overwrote the first.
 *
 * The two columns added a commit ago are carried over and then dropped.
 * Leaving them would give "the file" two sources of truth, which is exactly
 * the sort of thing that goes quietly out of step.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submission_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained('submissions')->onDelete('cascade');

            // Where it sits on the 'public' disk, under a random name.
            $table->string('file_url');

            // What the student called it, which is what the download is
            // served as — the stored name is random on purpose.
            $table->string('original_name');

            // Shown beside the name so a student can tell two drafts apart
            // without opening them.
            $table->unsignedBigInteger('size')->nullable();

            $table->timestamps();
        });

        // Anything already handed in, before this table existed.
        if (Schema::hasColumn('submissions', 'file_url')) {
            $existing = DB::table('submissions')
                ->whereNotNull('file_url')
                ->get(['id', 'file_url', 'original_name', 'submitted_at']);

            foreach ($existing as $row) {
                DB::table('submission_files')->insert([
                    'submission_id' => $row->id,
                    'file_url' => $row->file_url,
                    'original_name' => $row->original_name ?: basename($row->file_url),
                    'size' => null,
                    'created_at' => $row->submitted_at ?: now(),
                    'updated_at' => $row->submitted_at ?: now(),
                ]);
            }

            Schema::table('submissions', function (Blueprint $table) {
                $table->dropColumn(['file_url', 'original_name']);
            });
        }
    }

    public function down(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->string('file_url')->nullable()->after('user_id');
            $table->string('original_name')->nullable()->after('file_url');
        });

        // Only the first file can go back, which is the shape that column
        // could hold. Anything beyond it is lost on the way down.
        $first = DB::table('submission_files')->orderBy('id')->get()->unique('submission_id');

        foreach ($first as $file) {
            DB::table('submissions')->where('id', $file->submission_id)->update([
                'file_url' => $file->file_url,
                'original_name' => $file->original_name,
            ]);
        }

        Schema::dropIfExists('submission_files');
    }
};

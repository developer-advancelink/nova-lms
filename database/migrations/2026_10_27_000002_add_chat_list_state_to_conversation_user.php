<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pin, archive and delete for the chat list.
 *
 * All three are per participant, which is why they belong on the pivot and not
 * on the conversation: pinning a chat is a statement about my own list, and a
 * lecturer tidying theirs must not reorder or empty a student's.
 *
 * `cleared_before_id` is how delete works. Removing the participation row would
 * be the obvious alternative, but in a direct chat that leaves the other person
 * talking to someone who can never answer, and in a group it silently turns
 * "clear this from my list" into "leave". Instead the row stays and this marker
 * hides every message up to that point; the conversation reappears, holding
 * only what is new, if anyone posts again. That is also what a messaging app
 * does.
 *
 * A message id rather than a timestamp, deliberately. Laravel stores timestamps
 * to the second, and two chat messages landing in the same second is ordinary,
 * so a `cleared_at` comparison would eventually hide a message that arrived
 * just after the clear. Ids are exact and monotonic, and the failure mode being
 * avoided here is the bad one: silently swallowing a message someone sent.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversation_user', function (Blueprint $table) {
            $table->timestamp('pinned_at')->nullable()->after('last_read_at');
            $table->timestamp('archived_at')->nullable()->after('pinned_at');
            // No foreign key: the marker must survive its message being
            // deleted, and cascading it to null would un-clear the chat.
            $table->unsignedBigInteger('cleared_before_id')->nullable()->after('archived_at');
        });
    }

    public function down(): void
    {
        Schema::table('conversation_user', function (Blueprint $table) {
            $table->dropColumn(['pinned_at', 'archived_at', 'cleared_before_id']);
        });
    }
};

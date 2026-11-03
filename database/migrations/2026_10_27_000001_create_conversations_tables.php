<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Turns the email-shaped inbox into chat.
 *
 * The old model was a tree: a root message carried a subject, named exactly one
 * receiver, and replies hung off it by parent_id. That cannot express a group —
 * there is nowhere to put the third person — and it cannot express "unread"
 * for more than one reader, because read_at lived on the message itself.
 *
 * So the conversation becomes the thing that exists: it holds the participants,
 * and read state is per participant on the pivot. Messages belong to a
 * conversation and know only who sent them.
 *
 * Existing threads are migrated, not dropped — every root message and its
 * replies become one direct conversation between the two people involved, and
 * their read_at values become the pivot's last_read_at so unread badges survive.
 * The columns that model replaces are removed afterwards rather than left
 * nullable, so there is one way to express a conversation rather than two.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            // Null for a direct chat — its title is just the other person's
            // name, which depends on who is looking.
            $table->string('name')->nullable();
            $table->boolean('is_group')->default(false);
            $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            // Denormalised so the conversation list can order by recent
            // activity without a join or a subquery per row.
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();

            $table->index('last_message_at');
        });

        Schema::create('conversation_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Everything after this timestamp that someone else sent is unread.
            $table->timestamp('last_read_at')->nullable();
            $table->timestamps();

            $table->unique(['conversation_id', 'user_id']);
        });

        Schema::table('messages', function (Blueprint $table) {
            // Nullable only so the backfill below can run in this same
            // migration; after it, every message has one.
            $table->foreignId('conversation_id')->nullable()->after('id')
                ->constrained()->cascadeOnDelete();
            $table->string('attachment_path')->nullable()->after('body');
            $table->string('attachment_name')->nullable()->after('attachment_path');
        });

        $this->migrateThreadsToConversations();

        Schema::table('messages', function (Blueprint $table) {
            $table->dropForeign(['receiver_id']);
            $table->dropForeign(['parent_id']);
            $table->dropForeign(['course_id']);
            // course_id goes too: the conversation carries the module tag now,
            // and two places to store it is two places to disagree.
            $table->dropColumn(['receiver_id', 'parent_id', 'course_id', 'subject', 'read_at']);
        });
    }

    /**
     * One direct conversation per pair of people, however many threads they
     * had. Threads were already just "a message and its replies", so merging
     * them is what makes the result read as a chat history rather than as a
     * list of disconnected subjects.
     */
    private function migrateThreadsToConversations(): void
    {
        $pairs = [];   // "lowId:highId" => conversation id
        $courses = []; // conversation id => first module tag seen

        $roots = DB::table('messages')->whereNull('parent_id')->orderBy('id')->get();

        foreach ($roots as $root) {
            $members = [$root->sender_id, $root->receiver_id];
            sort($members);
            $key = implode(':', $members);

            if (! isset($pairs[$key])) {
                $pairs[$key] = DB::table('conversations')->insertGetId([
                    'name'       => null,
                    'is_group'   => false,
                    'course_id'  => $root->course_id,
                    'created_by' => $root->sender_id,
                    'created_at' => $root->created_at,
                    'updated_at' => $root->updated_at,
                ]);

                foreach (array_unique($members) as $userId) {
                    DB::table('conversation_user')->insert([
                        'conversation_id' => $pairs[$key],
                        'user_id'         => $userId,
                        'last_read_at'    => null,
                        'created_at'      => $root->created_at,
                        'updated_at'      => $root->updated_at,
                    ]);
                }
            }

            $conversationId = $pairs[$key];
            $courses[$conversationId] ??= $root->course_id;

            DB::table('messages')
                ->where(fn ($q) => $q->where('id', $root->id)->orWhere('parent_id', $root->id))
                ->update(['conversation_id' => $conversationId]);
        }

        foreach (array_values($pairs) as $conversationId) {
            DB::table('conversations')->where('id', $conversationId)->update([
                'course_id'       => $courses[$conversationId] ?? null,
                'last_message_at' => DB::table('messages')
                    ->where('conversation_id', $conversationId)
                    ->max('created_at'),
            ]);

            // read_at was per message and only meaningful to the receiver, so
            // the latest message someone had read becomes their read marker.
            $participants = DB::table('conversation_user')
                ->where('conversation_id', $conversationId)
                ->pluck('user_id');

            foreach ($participants as $userId) {
                $lastRead = DB::table('messages')
                    ->where('conversation_id', $conversationId)
                    ->where('sender_id', '!=', $userId)
                    ->whereNotNull('read_at')
                    ->max('created_at');

                DB::table('conversation_user')
                    ->where('conversation_id', $conversationId)
                    ->where('user_id', $userId)
                    ->update(['last_read_at' => $lastRead]);
            }
        }
    }

    /**
     * Reversible in shape only. The columns come back, but the thread tree they
     * held cannot be reconstructed from a flat conversation, so rolling back
     * leaves the messages present and unthreaded.
     */
    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->foreignId('receiver_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('messages')->cascadeOnDelete();
            $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $table->string('subject')->nullable();
            $table->timestamp('read_at')->nullable();
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->dropForeign(['conversation_id']);
            $table->dropColumn(['conversation_id', 'attachment_path', 'attachment_name']);
        });

        Schema::dropIfExists('conversation_user');
        Schema::dropIfExists('conversations');
    }
};

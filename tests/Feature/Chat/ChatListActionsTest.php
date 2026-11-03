<?php

namespace Tests\Feature\Chat;

use App\Models\Conversation;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Message;
use App\Models\User;
use App\Services\InboxService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pin, archive and delete.
 *
 * All three write to the caller's own row on conversation_user, so the thing
 * worth pinning down is that none of them reaches anybody else: the other
 * participants' list, ordering and history must be untouched. Delete is the
 * one that could do real damage, so most of these are about it.
 */
class ChatListActionsTest extends TestCase
{
    use RefreshDatabase;

    private User $lecturer;
    private User $student;
    private User $classmate;
    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();

        $this->lecturer = User::factory()->lecturer('SPT')->create(['name' => 'Dr. Rashid']);
        $this->student = User::factory()->student('SPT')->create(['name' => 'Ampuan Zuhairah']);
        $this->classmate = User::factory()->student('SPT')->create(['name' => 'Siti Khadijah']);

        $this->course = Course::create([
            'code' => 'SPT101', 'name' => 'Module', 'department' => 'SPT',
            'lecturer_id' => $this->lecturer->id,
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31',
        ]);

        Enrollment::create(['user_id' => $this->student->id, 'course_id' => $this->course->id]);
        Enrollment::create(['user_id' => $this->classmate->id, 'course_id' => $this->course->id]);
    }

    private function chatBetween(User ...$users): Conversation
    {
        $conversation = Conversation::create(['course_id' => $this->course->id]);
        $conversation->participants()->attach(collect($users)->pluck('id')->all());

        return $conversation;
    }

    private function say(Conversation $chat, User $sender, string $body): Message
    {
        $message = $chat->messages()->create(['sender_id' => $sender->id, 'body' => $body]);

        $chat->forceFill(['last_message_at' => $message->created_at])->save();

        return $message;
    }

    /**
     * @return \Illuminate\Support\Collection<int, Conversation>
     */
    private function listFor(User $user)
    {
        return app(InboxService::class)->conversationsFor($user);
    }

    /* ---------------------------------------------------------------------
     | Pin
     * ------------------------------------------------------------------ */

    public function test_pinning_lifts_a_chat_above_more_recent_ones(): void
    {
        $old = $this->chatBetween($this->student, $this->lecturer);
        $new = $this->chatBetween($this->student, $this->classmate);

        $old->forceFill(['last_message_at' => now()->subWeek()])->save();
        $new->forceFill(['last_message_at' => now()])->save();

        $this->assertSame([$new->id, $old->id], $this->listFor($this->student)->pluck('id')->all());

        $this->actingAs($this->student)
            ->post(route('chat.conversations.pin', $old))
            ->assertRedirect();

        $this->assertSame([$old->id, $new->id], $this->listFor($this->student)->pluck('id')->all());
    }

    public function test_pinning_is_a_toggle(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer);

        $this->actingAs($this->student)->post(route('chat.conversations.pin', $chat));
        $this->assertTrue($chat->fresh()->isPinnedFor($this->student));

        $this->actingAs($this->student)->post(route('chat.conversations.pin', $chat));
        $this->assertFalse($chat->fresh()->isPinnedFor($this->student));
    }

    public function test_pinning_does_not_reorder_anyone_elses_list(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer);

        $this->actingAs($this->student)->post(route('chat.conversations.pin', $chat));

        $this->assertTrue($chat->fresh()->isPinnedFor($this->student));
        $this->assertFalse($chat->fresh()->isPinnedFor($this->lecturer));
    }

    /* ---------------------------------------------------------------------
     | Archive
     * ------------------------------------------------------------------ */

    public function test_archiving_is_a_toggle_and_is_per_person(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer);

        $this->actingAs($this->student)
            ->post(route('chat.conversations.archive', $chat))
            ->assertRedirect();

        $this->assertTrue($chat->fresh()->isArchivedFor($this->student));
        $this->assertFalse($chat->fresh()->isArchivedFor($this->lecturer));

        $this->actingAs($this->student)->post(route('chat.conversations.archive', $chat));
        $this->assertFalse($chat->fresh()->isArchivedFor($this->student));
    }

    public function test_an_archived_chat_stays_in_the_list_for_its_own_tab(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer);
        $this->say($chat, $this->lecturer, 'hello');

        $this->actingAs($this->student)->post(route('chat.conversations.archive', $chat));

        // Archived is a tab over the same list, not a second query — the row
        // has to still be there for the tab to show it.
        $this->assertTrue($this->listFor($this->student)->contains('id', $chat->id));
    }

    /* ---------------------------------------------------------------------
     | Delete
     * ------------------------------------------------------------------ */

    public function test_deleting_removes_the_chat_from_your_list_only(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer);
        $this->say($chat, $this->lecturer, 'Reminder about Assignment 2');

        $this->actingAs($this->student)
            ->delete(route('chat.conversations.destroy', $chat))
            ->assertRedirect('/inbox');

        $this->assertFalse($this->listFor($this->student)->contains('id', $chat->id));
        $this->assertTrue($this->listFor($this->lecturer)->contains('id', $chat->id));
    }

    public function test_deleting_destroys_nothing(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer);
        $this->say($chat, $this->lecturer, 'Reminder about Assignment 2');

        $this->actingAs($this->student)->delete(route('chat.conversations.destroy', $chat));

        // Still a real conversation with a real message and both people in it.
        $this->assertDatabaseCount('conversations', 1);
        $this->assertDatabaseCount('messages', 1);
        $this->assertTrue($chat->fresh()->includes($this->student));
    }

    public function test_the_other_person_still_sees_the_whole_history(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer);
        $this->say($chat, $this->lecturer, 'first');
        $this->say($chat, $this->student, 'second');

        $this->actingAs($this->student)->delete(route('chat.conversations.destroy', $chat));

        $this->actingAs($this->lecturer)
            ->get("/lecturer/inbox?c={$chat->id}")
            ->assertOk()
            ->assertSee('first')
            ->assertSee('second');
    }

    public function test_a_new_message_brings_the_chat_back_with_only_what_is_new(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer);
        $this->say($chat, $this->lecturer, 'old news');

        $this->actingAs($this->student)->delete(route('chat.conversations.destroy', $chat));
        $this->assertFalse($this->listFor($this->student)->contains('id', $chat->id));

        $this->say($chat, $this->lecturer, 'brand new');

        $this->assertTrue($this->listFor($this->student)->contains('id', $chat->id));

        $this->actingAs($this->student)
            ->get("/inbox?c={$chat->id}")
            ->assertOk()
            ->assertSee('brand new')
            ->assertDontSee('old news');
    }

    public function test_polling_does_not_hand_back_cleared_history(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer);
        $this->say($chat, $this->lecturer, 'old news');

        $this->actingAs($this->student)->delete(route('chat.conversations.destroy', $chat));

        $this->say($chat, $this->lecturer, 'brand new');

        // after=0 is what a freshly opened, emptied chat sends.
        $this->actingAs($this->student)
            ->getJson(route('chat.messages.poll', $chat).'?after=0')
            ->assertOk()
            ->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.body', 'brand new');
    }

    public function test_deleting_clears_the_unread_badge(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer);
        $this->say($chat, $this->lecturer, 'unread one');
        $this->say($chat, $this->lecturer, 'unread two');

        $this->assertSame(2, $chat->unreadCountFor($this->student));

        $this->actingAs($this->student)->delete(route('chat.conversations.destroy', $chat));

        $this->assertSame(0, $chat->fresh()->unreadCountFor($this->student));
    }

    public function test_deleting_an_archived_chat_brings_it_back_to_the_main_list(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer);
        $this->say($chat, $this->lecturer, 'old');

        $this->actingAs($this->student)->post(route('chat.conversations.archive', $chat));
        $this->actingAs($this->student)->post(route('chat.conversations.pin', $chat));
        $this->actingAs($this->student)->delete(route('chat.conversations.destroy', $chat));

        $this->say($chat, $this->lecturer, 'new');

        // A reply to a chat you deleted must land where you will see it, not
        // silently back into Archived.
        $this->assertFalse($chat->fresh()->isArchivedFor($this->student));
        $this->assertFalse($chat->fresh()->isPinnedFor($this->student));
    }

    public function test_messaging_someone_again_reopens_the_chat_you_deleted(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer);
        $this->say($chat, $this->lecturer, 'old');

        $this->actingAs($this->student)->delete(route('chat.conversations.destroy', $chat));

        // Starting a chat with them is deduplicated, so it must resolve back
        // to the same conversation rather than making a second one.
        $this->actingAs($this->student)
            ->post('/chat/conversations', ['type' => 'direct', 'recipient_id' => $this->lecturer->id])
            ->assertRedirect('/inbox?c='.$chat->id);

        $this->assertDatabaseCount('conversations', 1);
    }

    /* ---------------------------------------------------------------------
     | Leave a group
     * ------------------------------------------------------------------ */

    private function group(User ...$users): Conversation
    {
        $group = Conversation::create([
            'name' => 'SPT101 Study Group',
            'is_group' => true,
            'course_id' => $this->course->id,
        ]);

        $group->participants()->attach(collect($users)->pluck('id')->all());

        return $group;
    }

    public function test_leaving_a_group_ends_membership(): void
    {
        $group = $this->group($this->student, $this->lecturer, $this->classmate);

        $this->actingAs($this->student)
            ->post(route('chat.conversations.leave', $group))
            ->assertRedirect('/inbox');

        $group = $group->fresh();

        $this->assertFalse($group->includes($this->student));
        $this->assertFalse($this->listFor($this->student)->contains('id', $group->id));

        // Unlike delete, this is not a view preference — the group is gone for
        // them even to open.
        $this->actingAs($this->student)
            ->get("/inbox?c={$group->id}")
            ->assertOk()
            ->assertDontSee('SPT101 Study Group');
    }

    public function test_the_group_carries_on_for_everyone_else(): void
    {
        $group = $this->group($this->student, $this->lecturer, $this->classmate);
        $this->say($group, $this->student, 'see you all next week');

        $this->actingAs($this->student)->post(route('chat.conversations.leave', $group));

        $group = $group->fresh();

        $this->assertEqualsCanonicalizing(
            [$this->lecturer->id, $this->classmate->id],
            $group->participants->pluck('id')->all()
        );

        // What they already sent stays: rewriting the history as a side effect
        // of someone leaving would be worse than a departed author.
        $this->actingAs($this->lecturer)
            ->get("/lecturer/inbox?c={$group->id}")
            ->assertOk()
            ->assertSee('see you all next week');
    }

    public function test_messages_stop_arriving_after_leaving(): void
    {
        $group = $this->group($this->student, $this->lecturer);

        $this->actingAs($this->student)->post(route('chat.conversations.leave', $group));

        $this->say($group, $this->lecturer, 'posted after they left');

        $this->assertFalse($this->listFor($this->student)->contains('id', $group->id));

        // And they cannot post back into it.
        $this->actingAs($this->student)
            ->postJson("/chat/conversations/{$group->id}/messages", ['body' => 'still here'])
            ->assertNotFound();
    }

    public function test_a_direct_chat_cannot_be_left(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer);

        // Leaving a one-to-one chat is just deleting it, which has its own
        // endpoint; this one must not quietly do something different.
        $this->actingAs($this->student)
            ->post(route('chat.conversations.leave', $chat))
            ->assertNotFound();

        $this->assertTrue($chat->fresh()->includes($this->student));
    }

    public function test_a_non_participant_cannot_leave_a_group(): void
    {
        $group = $this->group($this->lecturer, $this->classmate);

        $this->actingAs($this->student)
            ->post(route('chat.conversations.leave', $group))
            ->assertNotFound();

        $this->assertSame(2, $group->fresh()->participants->count());
    }

    public function test_leaving_does_not_destroy_the_conversation(): void
    {
        $group = $this->group($this->student);

        $this->actingAs($this->student)->post(route('chat.conversations.leave', $group));

        // Unreachable now, but not deleted: tidying a list should not quietly
        // destroy a conversation and its attachments.
        $this->assertDatabaseCount('conversations', 1);
        $this->assertSame(0, $group->fresh()->participants->count());
    }

    /* ---------------------------------------------------------------------
     | Access
     * ------------------------------------------------------------------ */

    public function test_a_non_participant_cannot_pin_archive_or_delete(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer);

        $this->actingAs($this->classmate)->post(route('chat.conversations.pin', $chat))->assertNotFound();
        $this->actingAs($this->classmate)->post(route('chat.conversations.archive', $chat))->assertNotFound();
        $this->actingAs($this->classmate)->delete(route('chat.conversations.destroy', $chat))->assertNotFound();

        $this->assertFalse($chat->fresh()->isPinnedFor($this->student));
        $this->assertTrue($this->listFor($this->student)->contains('id', $chat->id));
    }

    public function test_an_admin_cannot_reach_these_actions(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer);

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('chat.conversations.destroy', $chat))
            ->assertForbidden();
    }

    public function test_a_guest_is_sent_to_login(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer);

        $this->post(route('chat.conversations.pin', $chat))->assertRedirect('/login');
    }

    /* ---------------------------------------------------------------------
     | The screen
     * ------------------------------------------------------------------ */

    public function test_the_chat_list_offers_all_three_actions(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer);
        $this->say($chat, $this->lecturer, 'hello');

        $this->actingAs($this->student)
            ->get('/inbox')
            ->assertOk()
            ->assertSee('Pin chat')
            ->assertSee('Archive chat')
            ->assertSee('Delete chat')
            // Each row carries its own action endpoints. Asserted by key, not
            // by URL: the payload goes through Js::from, which escapes slashes
            // twice so it can live in an attribute, and pinning that escaping
            // scheme into a test would break on a Laravel upgrade without
            // anything actually being wrong.
            ->assertSee('pinUrl')
            ->assertSee('archiveUrl')
            ->assertSee('deleteUrl');
    }

    public function test_leave_group_is_offered_and_is_marked_as_group_only(): void
    {
        $group = $this->group($this->student, $this->lecturer, $this->classmate);
        $this->say($group, $this->lecturer, 'hello');

        $this->actingAs($this->student)
            ->get('/inbox')
            ->assertOk()
            ->assertSee('Leave group')
            // The item is rendered for every row and hidden by x-show, so the
            // guard that actually matters is the flag the template reads.
            ->assertSee('x-show="c.isGroup"', false)
            ->assertSee('leaveUrl');
    }
}

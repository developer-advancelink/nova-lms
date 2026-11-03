<?php

namespace Tests\Feature\Chat;

use App\Models\Conversation;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The chat: who may start one, who may post into one, and what read state
 * means once more than two people are involved.
 *
 * Department isolation has its own file; these are the rules that are specific
 * to conversations.
 */
class ChatTest extends TestCase
{
    use RefreshDatabase;

    private User $lecturer;
    private User $student;
    private User $classmate;
    private User $outsider;
    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('chat');

        $this->lecturer = User::factory()->lecturer('SPT')->create(['name' => 'Dr. Rashid']);
        $this->student = User::factory()->student('SPT')->create(['name' => 'Ampuan Zuhairah']);
        $this->classmate = User::factory()->student('SPT')->create(['name' => 'Siti Khadijah']);
        // Same department, enrolled in nothing — the case that tells
        // "department works" apart from "enrolment works".
        $this->outsider = User::factory()->student('SPT')->create(['name' => 'Amin Haziq']);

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

    /* ---------------------------------------------------------------------
     | Starting one
     * ------------------------------------------------------------------ */

    public function test_a_student_can_start_a_chat_with_a_lecturer_and_a_classmate(): void
    {
        foreach ([$this->lecturer, $this->classmate] as $other) {
            $this->actingAs($this->student)
                ->post('/chat/conversations', ['type' => 'direct', 'recipient_id' => $other->id])
                ->assertRedirect();
        }

        $this->assertSame(2, Conversation::count());
    }

    public function test_a_student_cannot_start_a_chat_with_someone_from_no_shared_module(): void
    {
        $this->actingAs($this->student)
            ->post('/chat/conversations', ['type' => 'direct', 'recipient_id' => $this->outsider->id])
            ->assertSessionHasErrors('recipient_id');

        $this->assertSame(0, Conversation::count());
    }

    public function test_starting_a_direct_chat_twice_reopens_the_same_one(): void
    {
        // The old inbox made a new thread per subject, which is how one pair of
        // people ended up with three parallel conversations.
        $this->actingAs($this->student)
            ->post('/chat/conversations', ['type' => 'direct', 'recipient_id' => $this->lecturer->id]);

        $first = Conversation::sole();

        $this->actingAs($this->student)
            ->post('/chat/conversations', ['type' => 'direct', 'recipient_id' => $this->lecturer->id])
            ->assertRedirect('/inbox?c='.$first->id);

        $this->assertSame(1, Conversation::count());
    }

    public function test_the_other_person_reopens_the_same_chat_too(): void
    {
        $this->actingAs($this->student)
            ->post('/chat/conversations', ['type' => 'direct', 'recipient_id' => $this->lecturer->id]);

        $this->actingAs($this->lecturer)
            ->post('/chat/conversations', ['type' => 'direct', 'recipient_id' => $this->student->id]);

        $this->assertSame(1, Conversation::count());
    }

    public function test_a_group_includes_its_creator(): void
    {
        $this->actingAs($this->student)->post('/chat/conversations', [
            'type' => 'group',
            'name' => 'SPT101 Study Group',
            'participants' => [$this->lecturer->id, $this->classmate->id],
            'course_id' => $this->course->id,
        ])->assertRedirect();

        $group = Conversation::sole();

        $this->assertTrue($group->is_group);
        $this->assertSame('SPT101 Study Group', $group->name);
        $this->assertEqualsCanonicalizing(
            [$this->student->id, $this->lecturer->id, $this->classmate->id],
            $group->participants->pluck('id')->all()
        );
    }

    public function test_a_group_needs_a_name_and_at_least_one_other_person(): void
    {
        $this->actingAs($this->student)
            ->post('/chat/conversations', ['type' => 'group', 'participants' => [$this->lecturer->id]])
            ->assertSessionHasErrors('name');

        $this->actingAs($this->student)
            ->post('/chat/conversations', ['type' => 'group', 'name' => 'Lonely'])
            ->assertSessionHasErrors('participants');

        $this->assertSame(0, Conversation::count());
    }

    /* ---------------------------------------------------------------------
     | Posting
     * ------------------------------------------------------------------ */

    public function test_a_participant_can_post(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer);

        $this->actingAs($this->student)
            ->postJson("/chat/conversations/{$chat->id}/messages", ['body' => 'Good morning'])
            ->assertCreated()
            ->assertJsonPath('message.body', 'Good morning')
            ->assertJsonPath('message.isOwn', true);

        $this->assertSame(1, $chat->messages()->count());
    }

    public function test_a_non_participant_cannot_post(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer);

        $this->actingAs($this->classmate)
            ->postJson("/chat/conversations/{$chat->id}/messages", ['body' => 'let me in'])
            ->assertNotFound();

        $this->assertSame(0, $chat->messages()->count());
    }

    public function test_a_message_needs_a_body_or_a_file(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer);

        $this->actingAs($this->student)
            ->postJson("/chat/conversations/{$chat->id}/messages", ['body' => '   '])
            ->assertJsonValidationErrors('body');
    }

    public function test_posting_bumps_the_conversation_up_the_list(): void
    {
        $older = $this->chatBetween($this->student, $this->lecturer);
        $newer = $this->chatBetween($this->student, $this->classmate);

        $older->forceFill(['last_message_at' => now()->subWeek()])->save();
        $newer->forceFill(['last_message_at' => now()->subDay()])->save();

        $this->actingAs($this->student)
            ->postJson("/chat/conversations/{$older->id}/messages", ['body' => 'ping']);

        $this->assertTrue($older->fresh()->last_message_at->gt($newer->fresh()->last_message_at));
    }

    /* ---------------------------------------------------------------------
     | Attachments
     * ------------------------------------------------------------------ */

    public function test_an_attachment_is_stored_and_served_under_its_original_name(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer);

        $this->actingAs($this->student)->post("/chat/conversations/{$chat->id}/messages", [
            'file' => UploadedFile::fake()->create('ER Diagram v2.pdf', 20, 'application/pdf'),
        ])->assertCreated();

        $message = $chat->messages()->sole();

        Storage::disk('chat')->assertExists($message->attachment_path);
        $this->assertSame('ER Diagram v2.pdf', $message->attachment_name);
        // Stored under a random name, served under the human one.
        $this->assertStringNotContainsString('ER Diagram', $message->attachment_path);

        $this->actingAs($this->lecturer)
            ->get(route('chat.attachments.show', $message))
            ->assertOk()
            ->assertDownload('ER Diagram v2.pdf');
    }

    public function test_a_non_participant_cannot_fetch_an_attachment(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer);

        $this->actingAs($this->student)->post("/chat/conversations/{$chat->id}/messages", [
            'file' => UploadedFile::fake()->create('private.pdf', 10, 'application/pdf'),
        ]);

        $this->actingAs($this->classmate)
            ->get(route('chat.attachments.show', $chat->messages()->sole()))
            ->assertNotFound();
    }

    public function test_an_executable_cannot_be_attached(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer);

        $this->actingAs($this->student)
            ->postJson("/chat/conversations/{$chat->id}/messages", [
                'file' => UploadedFile::fake()->create('payload.exe', 10),
            ])
            ->assertJsonValidationErrors('file');
    }

    public function test_deleting_a_message_removes_its_file(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer);

        $this->actingAs($this->student)->post("/chat/conversations/{$chat->id}/messages", [
            'file' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
        ]);

        $message = $chat->messages()->sole();
        $path = $message->attachment_path;

        $this->actingAs($this->student)
            ->deleteJson(route('chat.messages.destroy', $message))
            ->assertOk();

        Storage::disk('chat')->assertMissing($path);
        $this->assertSame(0, $chat->messages()->count());
    }

    /* ---------------------------------------------------------------------
     | Editing and deleting
     * ------------------------------------------------------------------ */

    public function test_only_the_sender_may_edit_or_delete(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer);

        $message = $chat->messages()->create([
            'sender_id' => $this->student->id,
            'body' => 'mine',
        ]);

        // In the conversation, but did not send it.
        $this->actingAs($this->lecturer)
            ->patchJson(route('chat.messages.update', $message), ['body' => 'theirs'])
            ->assertNotFound();

        $this->actingAs($this->lecturer)
            ->deleteJson(route('chat.messages.destroy', $message))
            ->assertNotFound();

        $this->assertSame('mine', $message->fresh()->body);

        $this->actingAs($this->student)
            ->patchJson(route('chat.messages.update', $message), ['body' => 'edited'])
            ->assertOk();

        $this->assertSame('edited', $message->fresh()->body);
    }

    /* ---------------------------------------------------------------------
     | Unread state
     * ------------------------------------------------------------------ */

    public function test_unread_counts_only_what_someone_else_sent(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer, $this->classmate);

        foreach ([$this->lecturer, $this->classmate, $this->student] as $sender) {
            $chat->messages()->create(['sender_id' => $sender->id, 'body' => 'hi']);
        }

        $this->assertSame(2, $chat->unreadCountFor($this->student));
        $this->assertSame(2, $chat->unreadCountFor($this->lecturer));
    }

    public function test_opening_a_chat_clears_its_badge(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer);
        $chat->messages()->create(['sender_id' => $this->lecturer->id, 'body' => 'hi']);

        $this->assertSame(1, $chat->unreadCountFor($this->student));

        $this->actingAs($this->student)->get("/inbox?c={$chat->id}")->assertOk();

        $this->assertSame(0, $chat->fresh()->load('participants')->unreadCountFor($this->student));
    }

    public function test_sending_does_not_leave_your_own_message_unread(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer);

        $this->actingAs($this->student)
            ->postJson("/chat/conversations/{$chat->id}/messages", ['body' => 'hello']);

        $this->assertSame(0, $chat->fresh()->load('participants')->unreadCountFor($this->student));
    }

    /* ---------------------------------------------------------------------
     | Polling
     * ------------------------------------------------------------------ */

    public function test_polling_returns_only_what_is_newer(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer);

        $first = $chat->messages()->create(['sender_id' => $this->lecturer->id, 'body' => 'one']);
        $chat->messages()->create(['sender_id' => $this->lecturer->id, 'body' => 'two']);

        $this->actingAs($this->student)
            ->getJson(route('chat.messages.poll', $chat)."?after={$first->id}")
            ->assertOk()
            ->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.body', 'two');
    }

    public function test_a_non_participant_cannot_poll(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer);

        $this->actingAs($this->classmate)
            ->getJson(route('chat.messages.poll', $chat))
            ->assertNotFound();
    }

    /* ---------------------------------------------------------------------
     | Who has a chat at all
     * ------------------------------------------------------------------ */

    public function test_an_admin_cannot_reach_the_chat_endpoints(): void
    {
        $admin = User::factory()->admin()->create();
        $chat = $this->chatBetween($this->student, $this->lecturer);

        // An admin's visible modules are every module, so without the
        // middleware they could message the whole system.
        $this->actingAs($admin)
            ->post('/chat/conversations', ['type' => 'direct', 'recipient_id' => $this->student->id])
            ->assertForbidden();

        $this->actingAs($admin)
            ->postJson("/chat/conversations/{$chat->id}/messages", ['body' => 'hello'])
            ->assertForbidden();
    }

    public function test_a_guest_is_sent_to_login(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer);

        $this->post("/chat/conversations/{$chat->id}/messages", ['body' => 'hi'])
            ->assertRedirect('/login');
    }

    /* ---------------------------------------------------------------------
     | Presentation
     * ------------------------------------------------------------------ */

    public function test_a_direct_chat_is_titled_after_the_other_person(): void
    {
        $chat = $this->chatBetween($this->student, $this->lecturer)->load('participants');

        $this->assertSame('Dr. Rashid', $chat->titleFor($this->student));
        $this->assertSame('Ampuan Zuhairah', $chat->titleFor($this->lecturer));
    }

    public function test_a_group_subtitle_keeps_an_honorific_with_its_name(): void
    {
        // "Dr. Rashid" shortened to its first word alone would read as "Dr.",
        // which names nobody.
        $group = Conversation::create(['name' => 'Study Group', 'is_group' => true]);
        $group->participants()->attach([$this->student->id, $this->lecturer->id, $this->classmate->id]);

        $this->assertSame('You, Dr. Rashid, Siti', $group->load('participants')->subtitleFor($this->student));
    }

    public function test_only_my_own_conversations_are_listed(): void
    {
        $mine = $this->chatBetween($this->student, $this->lecturer);
        $mine->messages()->create(['sender_id' => $this->lecturer->id, 'body' => 'for me']);

        $theirs = $this->chatBetween($this->classmate, $this->lecturer);
        $theirs->messages()->create(['sender_id' => $this->lecturer->id, 'body' => 'not for me']);

        $this->actingAs($this->student)
            ->get('/inbox')
            ->assertOk()
            ->assertSee('for me')
            ->assertDontSee('not for me');
    }
}

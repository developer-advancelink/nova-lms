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
 * The unread count on the Chats row in the sidebar.
 *
 * The rail is drawn on every screen, so this is the one place the app tells
 * somebody that a message is waiting while they are somewhere else entirely.
 * It has to agree with the badges on the chat rows, which means sharing their
 * rules rather than restating them: a message of your own is not unread, and
 * one you cleared away is gone rather than waiting.
 */
class SidebarUnreadBadgeTest extends TestCase
{
    use RefreshDatabase;

    private User $lecturer;
    private User $student;
    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();

        $this->lecturer = User::factory()->lecturer('SPT')->create(['name' => 'Dr. Rashid']);
        $this->student = User::factory()->student('SPT')->create(['name' => 'Amin Haziq']);

        $this->course = Course::create([
            'code' => 'SPT101', 'name' => 'Module', 'department' => 'SPT',
            'lecturer_id' => $this->lecturer->id,
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31',
        ]);

        Enrollment::create(['user_id' => $this->student->id, 'course_id' => $this->course->id]);
    }

    private function chat(): Conversation
    {
        $conversation = Conversation::create(['course_id' => $this->course->id]);
        $conversation->participants()->attach([$this->student->id, $this->lecturer->id]);

        return $conversation;
    }

    private function say(Conversation $chat, User $sender, string $body): Message
    {
        $message = $chat->messages()->create(['sender_id' => $sender->id, 'body' => $body]);

        $chat->forceFill(['last_message_at' => $message->created_at])->save();

        return $message;
    }

    private function unread(User $user): int
    {
        return app(InboxService::class)->unreadTotal($user);
    }

    public function test_nothing_waiting_draws_no_badge(): void
    {
        $this->chat();

        $this->assertSame(0, $this->unread($this->student));

        $this->actingAs($this->student)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('unread message');
    }

    public function test_a_message_from_somebody_else_is_counted_on_every_screen(): void
    {
        $chat = $this->chat();
        $this->say($chat, $this->lecturer, 'hi amin');
        $this->say($chat, $this->lecturer, 'one more thing');

        $this->assertSame(2, $this->unread($this->student));

        // The point of putting it in the rail: it is there while the person
        // is somewhere with nothing to do with chat.
        $this->actingAs($this->student)
            ->get('/calendar')
            ->assertOk()
            ->assertSee('2 unread messages');
    }

    public function test_your_own_messages_are_not_waiting_for_you(): void
    {
        $chat = $this->chat();
        $this->say($chat, $this->student, 'sir, about the report');

        $this->assertSame(0, $this->unread($this->student));
        $this->assertSame(1, $this->unread($this->lecturer));
    }

    public function test_opening_the_chat_clears_it(): void
    {
        $chat = $this->chat();
        $this->say($chat, $this->lecturer, 'hi amin');

        $this->assertSame(1, $this->unread($this->student));

        $this->actingAs($this->student)
            ->get('/inbox?c='.$chat->id)
            ->assertOk();

        $this->assertSame(0, $this->unread($this->student->fresh()));
    }

    public function test_an_archived_chat_still_counts(): void
    {
        $chat = $this->chat();
        $this->say($chat, $this->lecturer, 'hi amin');

        $chat->toggleArchiveFor($this->student);

        // Archiving tidies the list; it does not read anything. A badge that
        // ignored this would go quiet over a message nobody had seen.
        $this->assertSame(1, $this->unread($this->student));
    }

    public function test_the_total_agrees_with_the_per_row_counts(): void
    {
        $first = $this->chat();
        $second = $this->chat();

        $this->say($first, $this->lecturer, 'one');
        $this->say($first, $this->lecturer, 'two');
        $this->say($second, $this->lecturer, 'three');

        $inbox = app(InboxService::class);
        $rows = $inbox->unreadCounts($this->student, $inbox->conversationsFor($this->student));

        $this->assertSame(
            array_sum($rows),
            $inbox->unreadTotal($this->student),
            'The rail and the rows disagree about what is unread.'
        );
    }
}

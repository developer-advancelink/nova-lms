<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The help page, against the app it describes.
 *
 * Documentation rots quietly: nothing breaks when a screen is renamed, so
 * the page went on describing a "+ Compose" button, a subject line and an
 * account drawer, none of which NOVA has. These assertions are the cheapest
 * way to notice next time.
 */
class HelpPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_calls_the_messaging_screen_chats(): void
    {
        $this->actingAs(User::factory()->student('SPT')->create())
            ->get('/help')
            ->assertOk()
            ->assertSee('Chats &amp; Calendar', false)
            // The sidebar has said Chats for a while; the quick links said
            // Inbox.
            ->assertDontSee('Inbox &amp; Calendar', false);
    }

    public function test_it_does_not_describe_controls_that_do_not_exist(): void
    {
        $response = $this->actingAs(User::factory()->student('SPT')->create())
            ->get('/help')
            ->assertOk();

        // There is no Compose button, no subject line, and no account drawer.
        $response->assertDontSee('+ Compose');
        $response->assertDontSee('enter a subject');
        $response->assertDontSee('account drawer');
    }

    public function test_a_student_is_told_how_work_is_handed_in(): void
    {
        $this->actingAs(User::factory()->student('SPT')->create())
            ->get('/help')
            ->assertOk()
            ->assertSee('How do I hand work in?')
            ->assertSee('upload your file at the bottom of the page')
            // The page used to say NOVA took no uploads at all. It does now,
            // and nothing about a help article breaks when that changes.
            ->assertDontSee('NOVA does not take uploads from students.');
    }

    public function test_a_lecturer_is_told_they_can_name_a_type(): void
    {
        $this->actingAs(User::factory()->lecturer('SPT')->create())
            ->get('/lecturer/help')
            ->assertOk()
            ->assertSee('name the type yourself');
    }

    public function test_the_language_question_follows_what_is_offered(): void
    {
        $student = User::factory()->student('SPT')->create();

        config(['tenant.locales' => ['en' => 'English', 'ms' => 'Bahasa Melayu']]);

        $this->actingAs($student)
            ->get('/help')
            ->assertOk()
            ->assertSee('Can I use NOVA in another language?');

        // An institution offering one language should not be told about a
        // control it does not draw.
        config(['tenant.locales' => ['en' => 'English']]);

        $this->actingAs($student)
            ->get('/help')
            ->assertOk()
            ->assertDontSee('Can I use NOVA in another language?');
    }

    public function test_the_articles_themselves_are_translated(): void
    {
        // The questions and answers reach __() through a variable, so the
        // drift guard in LocalisationTest cannot see them. This is what
        // catches an article added in English and never translated.
        $this->actingAs(User::factory()->student('SPT')->create())
            ->withSession(['locale' => 'ms'])
            ->get('/help')
            ->assertOk()
            ->assertSee('Bagaimana saya log masuk ke NOVA?')
            ->assertSee('Buka tugasan itu dan muat naik fail anda')
            ->assertSee('Sembang &amp; Kalendar', false);
    }

    public function test_the_role_specific_section_differs_by_role(): void
    {
        $this->actingAs(User::factory()->lecturer('SPT')->create())
            ->get('/lecturer/help')
            ->assertOk()
            ->assertSee('Managing Courses &amp; Students', false)
            ->assertSee('How do I grade student submissions?');

        $this->actingAs(User::factory()->student('SPT')->create())
            ->get('/help')
            ->assertOk()
            ->assertSee('Courses &amp; Assignments', false)
            ->assertDontSee('How do I grade student submissions?');
    }
}

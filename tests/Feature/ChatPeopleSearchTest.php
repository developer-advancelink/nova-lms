<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Finding a person to start a chat with.
 *
 * The picker filtered on name and role, which is no help on a roll of
 * several hundred where names repeat and the institutional address is the
 * only thing that is certainly unique. The address now travels with each row
 * so it can be searched and, just as importantly, read.
 */
class ChatPeopleSearchTest extends TestCase
{
    use RefreshDatabase;

    private function studentWithAClassmate(): User
    {
        $lecturer = User::factory()->lecturer('SPT')->create();

        $course = Course::create([
            'code' => 'SPT101',
            'name' => 'SPT101 module',
            'department' => 'SPT',
            'lecturer_id' => $lecturer->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]);

        $me = User::factory()->student('SPT')->create();
        $classmate = User::factory()->student('SPT')->create([
            'name' => 'Nur Aisyah',
            'email' => 'nur.aisyah@mindef.gov.bn',
        ]);

        foreach ([$me, $classmate] as $s) {
            Enrollment::create(['user_id' => $s->id, 'course_id' => $course->id]);
        }

        return $me;
    }

    public function test_each_person_carries_their_address(): void
    {
        $this->actingAs($this->studentWithAClassmate())
            ->get('/inbox')
            ->assertOk()
            // Inside the Alpine payload the picker filters over.
            ->assertSee('nur.aisyah@mindef.gov.bn', false);
    }

    public function test_the_search_box_says_it_takes_an_address(): void
    {
        $this->actingAs($this->studentWithAClassmate())
            ->get('/inbox')
            ->assertOk()
            ->assertSee('Search by name or email...');
    }

    public function test_the_filter_reads_the_address(): void
    {
        // The filtering itself is Alpine, so what is asserted here is that
        // the expression it runs looks at the address at all — the bug being
        // guarded against is a payload field nothing consults.
        $this->actingAs($this->studentWithAClassmate())
            ->get('/inbox')
            ->assertOk()
            ->assertSee('r.email.toLowerCase().includes(q)', false);
    }

    public function test_it_lists_nobody_from_another_department(): void
    {
        $me = $this->studentWithAClassmate();

        $outsider = User::factory()->student('PE')->create([
            'name' => 'Not Mine',
            'email' => 'outsider@mindef.gov.bn',
        ]);

        $this->actingAs($me)
            ->get('/inbox')
            ->assertOk()
            ->assertDontSee($outsider->email, false);
    }
}

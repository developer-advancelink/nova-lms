<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Schedule;
use App\Models\User;
use App\Support\CalendarFilter;
use App\Support\CalendarMonth;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * The calendar shows two different kinds of thing. Assignments are dated rows;
 * classes are weekly schedules with no dates at all until a month is chosen.
 * These pin the expansion, the two filters, and the rule that a filter can
 * never widen what someone sees.
 */
class CalendarTest extends TestCase
{
    use RefreshDatabase;

    private User $lecturer;
    private User $student;
    private Course $cs101;
    private Course $mgmt101;

    protected function setUp(): void
    {
        parent::setUp();

        // A Thursday, so "today" is never the same weekday as the schedules
        // below and an off-by-one in the expansion cannot pass by luck.
        Carbon::setTestNow(Carbon::parse('2026-10-01 08:00:00'));

        $this->lecturer = User::factory()->lecturer('SPT')->create();
        $this->student = User::factory()->student('SPT')->create();

        $this->cs101 = $this->module('CS101');
        $this->mgmt101 = $this->module('MGMT101');

        Enrollment::create(['user_id' => $this->student->id, 'course_id' => $this->cs101->id]);
        Enrollment::create(['user_id' => $this->student->id, 'course_id' => $this->mgmt101->id]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function module(string $code): Course
    {
        return Course::create([
            'code' => $code, 'name' => $code.' module', 'department' => 'SPT',
            'lecturer_id' => $this->lecturer->id,
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31',
        ]);
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function calendarFor(User $user, array $query = []): CalendarMonth
    {
        $visible = Course::visibleTo($user)->pluck('id');

        $request = Request::create('/calendar', 'GET', $query + ['month' => '2026-10']);
        $request->setUserResolver(fn () => $user);

        return new CalendarMonth(CalendarFilter::fromRequest($request, $visible));
    }

    /* ---------------------------------------------------------------------
     | Weekly classes become dated events
     * ------------------------------------------------------------------ */

    public function test_a_weekly_schedule_appears_on_every_matching_day_of_the_month(): void
    {
        Schedule::create([
            'course_id' => $this->cs101->id,
            'title' => 'Web Development Class',
            'day' => 'Monday',
            'time' => '10:00:00',
        ]);

        $classes = $this->calendarFor($this->student)->events();

        // 1 Oct 2026 is a Thursday, so the month's Mondays are 5, 12, 19 and
        // 26 — nothing before the 5th.
        $this->assertSame([5, 12, 19, 26], $classes->map(fn ($e) => $e->at->day)->all());
        $this->assertTrue($classes->every(fn ($e) => $e->at->format('H:i') === '10:00'));
        $this->assertTrue($classes->every(fn ($e) => $e->type === 'class'));
    }

    public function test_a_schedule_day_is_matched_regardless_of_casing(): void
    {
        Schedule::create([
            'course_id' => $this->cs101->id,
            'title' => 'Lab',
            'day' => 'monday',
            'time' => '09:00:00',
        ]);

        $this->assertCount(4, $this->calendarFor($this->student)->events());
    }

    public function test_a_class_does_not_repeat_outside_the_modules_run(): void
    {
        $short = $this->module('SHORT');
        $short->update(['start_date' => '2026-10-10', 'end_date' => '2026-10-20']);
        Enrollment::create(['user_id' => $this->student->id, 'course_id' => $short->id]);

        Schedule::create([
            'course_id' => $short->id,
            'title' => 'Short course class',
            'day' => 'Monday',
            'time' => '10:00:00',
        ]);

        $days = $this->calendarFor($this->student)->events()->map(fn ($e) => $e->at->day)->all();

        // A schedule is a rule with no end of its own, so only the Mondays
        // inside 10–20 October count: the 5th and the 26th are outside it.
        $this->assertSame([12, 19], $days);
    }

    public function test_assignments_and_classes_land_in_one_ordered_list(): void
    {
        Assignment::create([
            'course_id' => $this->cs101->id,
            'title' => 'Assignment 1',
            'due_date' => '2026-10-06 23:59:00',
        ]);

        Schedule::create([
            'course_id' => $this->cs101->id,
            'title' => 'Class',
            'day' => 'Monday',
            'time' => '10:00:00',
        ]);

        $events = $this->calendarFor($this->student)->events();

        // The Monday class on the 5th sorts before the deadline on the 6th.
        $this->assertSame('class', $events->first()->type);
        $this->assertSame(5, $events->first()->at->day);
        $this->assertSame('assignment', $events->get(1)->type);
    }

    /* ---------------------------------------------------------------------
     | Filtering
     * ------------------------------------------------------------------ */

    public function test_the_type_filter_narrows_to_one_kind(): void
    {
        Assignment::create([
            'course_id' => $this->cs101->id,
            'title' => 'Assignment 1',
            'due_date' => '2026-10-06 23:59:00',
        ]);

        Schedule::create([
            'course_id' => $this->cs101->id,
            'title' => 'Class',
            'day' => 'Monday',
            'time' => '10:00:00',
        ]);

        $onlyDeadlines = $this->calendarFor($this->student, ['types' => ['assignment']])->events();
        $onlyClasses = $this->calendarFor($this->student, ['types' => ['class']])->events();

        $this->assertCount(1, $onlyDeadlines);
        $this->assertSame('assignment', $onlyDeadlines->first()->type);

        $this->assertCount(4, $onlyClasses);
        $this->assertTrue($onlyClasses->every(fn ($e) => $e->type === 'class'));
    }

    public function test_no_type_selected_means_every_type(): void
    {
        Assignment::create([
            'course_id' => $this->cs101->id,
            'title' => 'Assignment 1',
            'due_date' => '2026-10-06 23:59:00',
        ]);

        Schedule::create([
            'course_id' => $this->cs101->id,
            'title' => 'Class',
            'day' => 'Monday',
            'time' => '10:00:00',
        ]);

        $this->assertCount(5, $this->calendarFor($this->student)->events());
    }

    public function test_the_module_filter_applies_to_both_kinds(): void
    {
        Assignment::create([
            'course_id' => $this->mgmt101->id,
            'title' => 'Other module deadline',
            'due_date' => '2026-10-06 23:59:00',
        ]);

        Schedule::create([
            'course_id' => $this->mgmt101->id,
            'title' => 'Other module class',
            'day' => 'Monday',
            'time' => '10:00:00',
        ]);

        Schedule::create([
            'course_id' => $this->cs101->id,
            'title' => 'My class',
            'day' => 'Tuesday',
            'time' => '10:00:00',
        ]);

        $events = $this->calendarFor($this->student, ['courses' => [$this->cs101->id]])->events();

        $this->assertTrue($events->every(fn ($e) => $e->courseCode === 'CS101'));
    }

    public function test_the_search_filter_matches_titles_of_both_kinds(): void
    {
        Assignment::create([
            'course_id' => $this->cs101->id,
            'title' => 'Database Design',
            'due_date' => '2026-10-06 23:59:00',
        ]);

        Schedule::create([
            'course_id' => $this->cs101->id,
            'title' => 'Database Lecture',
            'day' => 'Monday',
            'time' => '10:00:00',
        ]);

        Schedule::create([
            'course_id' => $this->cs101->id,
            'title' => 'Ethics Seminar',
            'day' => 'Tuesday',
            'time' => '10:00:00',
        ]);

        $events = $this->calendarFor($this->student, ['q' => 'database'])->events();

        $this->assertTrue($events->every(fn ($e) => str_contains(strtolower($e->title), 'database')));
        $this->assertSame(['assignment', 'class', 'class', 'class', 'class'], $events->map->type->sort()->values()->all());
    }

    public function test_an_underscore_in_a_search_is_a_literal_not_a_wildcard(): void
    {
        Assignment::create([
            'course_id' => $this->cs101->id,
            'title' => 'part_1',
            'due_date' => '2026-10-06 23:59:00',
        ]);

        Assignment::create([
            'course_id' => $this->cs101->id,
            'title' => 'partX1',
            'due_date' => '2026-10-07 23:59:00',
        ]);

        $events = $this->calendarFor($this->student, ['q' => 'part_1'])->events();

        $this->assertCount(1, $events);
        $this->assertSame('part_1', $events->first()->title);
    }

    /* ---------------------------------------------------------------------
     | A filter must never widen what you can see
     * ------------------------------------------------------------------ */

    public function test_asking_for_a_module_you_cannot_see_shows_nothing_extra(): void
    {
        $peLecturer = User::factory()->lecturer('PE')->create();

        $pe101 = Course::create([
            'code' => 'PE101', 'name' => 'PE module', 'department' => 'PE',
            'lecturer_id' => $peLecturer->id,
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31',
        ]);

        Assignment::create([
            'course_id' => $pe101->id,
            'title' => 'PE only deadline',
            'due_date' => '2026-10-06 23:59:00',
        ]);

        Schedule::create([
            'course_id' => $pe101->id,
            'title' => 'PE only class',
            'day' => 'Monday',
            'time' => '10:00:00',
        ]);

        // Hand-edited ?courses[]= pointing at another department's module.
        $events = $this->calendarFor($this->student, ['courses' => [$pe101->id]])->events();

        $this->assertTrue($events->every(fn ($e) => $e->courseCode !== 'PE101'));
    }

    /* ---------------------------------------------------------------------
     | The agenda panel
     * ------------------------------------------------------------------ */

    public function test_deadlines_are_seated_before_classes_fill_the_agenda(): void
    {
        // Two classes a week would otherwise push a deadline three weeks out
        // off a six-item list.
        foreach (['Monday', 'Wednesday'] as $day) {
            Schedule::create([
                'course_id' => $this->cs101->id,
                'title' => $day.' class',
                'day' => $day,
                'time' => '10:00:00',
            ]);
        }

        Assignment::create([
            'course_id' => $this->cs101->id,
            'title' => 'Far off deadline',
            'due_date' => '2026-10-29 23:59:00',
        ]);

        $agenda = $this->calendarFor($this->student)->agenda(6);

        $this->assertTrue(
            $agenda->contains(fn ($e) => $e->title === 'Far off deadline'),
            'A deadline four weeks out was crowded out by weekly classes.'
        );
        $this->assertCount(6, $agenda);
    }

    public function test_the_agenda_looks_forward_whatever_month_is_shown(): void
    {
        Assignment::create([
            'course_id' => $this->cs101->id,
            'title' => 'Next week',
            'due_date' => '2026-10-08 23:59:00',
        ]);

        // Paging back to a past month must not empty the panel.
        $agenda = $this->calendarFor($this->student, ['month' => '2026-03'])->agenda();

        $this->assertSame(['Next week'], $agenda->map->title->all());
    }

    public function test_a_past_deadline_is_not_in_the_agenda(): void
    {
        Assignment::create([
            'course_id' => $this->cs101->id,
            'title' => 'Already closed',
            'due_date' => '2026-09-20 23:59:00',
        ]);

        $this->assertCount(0, $this->calendarFor($this->student)->agenda());
    }

    /* ---------------------------------------------------------------------
     | The screen itself
     * ------------------------------------------------------------------ */

    public function test_both_calendars_render_with_classes_on_them(): void
    {
        Schedule::create([
            'course_id' => $this->cs101->id,
            'title' => 'Web Development Class',
            'day' => 'Monday',
            'time' => '10:00:00',
        ]);

        $this->actingAs($this->student)->get('/calendar')
            ->assertOk()
            ->assertSee('Web Development Class')
            ->assertSee('Classes');

        $this->actingAs($this->lecturer)->get('/lecturer/calendar')
            ->assertOk()
            ->assertSee('Web Development Class');
    }

    public function test_a_malformed_month_falls_back_to_this_month(): void
    {
        $this->actingAs($this->student)
            ->get('/calendar?month=not-a-month')
            ->assertOk()
            ->assertSee('October 2026');
    }
}

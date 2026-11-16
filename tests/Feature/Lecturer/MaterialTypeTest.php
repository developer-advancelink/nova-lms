<?php

namespace Tests\Feature\Lecturer;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Naming your own kind of module.
 *
 * NOVA ships three types and a module is often none of them. The select
 * carries an "Other…" option and a field to say what it is; what gets stored
 * is the word the lecturer typed, so the outline can head a block with it.
 */
class MaterialTypeTest extends TestCase
{
    use RefreshDatabase;

    private User $lecturer;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->lecturer = User::factory()->lecturer('SPT')->create();

        $this->course = Course::create([
            'code' => 'SPT101',
            'name' => 'SPT101 module',
            'department' => 'SPT',
            'lecturer_id' => $this->lecturer->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]);
    }

    private function upload(array $payload): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->lecturer)->post(
            "/lecturer/courses/{$this->course->id}/materials",
            array_merge([
                'title' => 'Week one reading',
                'file' => UploadedFile::fake()->create('reading.pdf', 64, 'application/pdf'),
                'week' => 'Week 1',
            ], $payload),
        );
    }

    public function test_the_form_offers_a_type_of_your_own(): void
    {
        $this->actingAs($this->lecturer)
            ->get("/lecturer/courses/{$this->course->id}?section=modules")
            ->assertOk()
            ->assertSee('custom_type', false)
            ->assertSee('Specify the type');
    }

    public function test_a_named_type_is_stored_rather_than_the_word_other(): void
    {
        $this->upload(['type' => 'other', 'custom_type' => 'Case Study'])
            ->assertRedirect();

        // 'other' is the choice, not the answer.
        $this->assertDatabaseHas('course_materials', [
            'course_id' => $this->course->id,
            'type' => 'case study',
        ]);

        $this->assertDatabaseMissing('course_materials', ['type' => 'other']);
    }

    public function test_the_named_type_heads_its_own_block_in_the_outline(): void
    {
        $this->upload(['type' => 'other', 'custom_type' => 'Case Study']);

        $this->actingAs($this->lecturer)
            ->get("/lecturer/courses/{$this->course->id}?section=modules")
            ->assertOk()
            ->assertSee('Case Study');
    }

    public function test_choosing_other_without_saying_what_is_refused(): void
    {
        $this->upload(['type' => 'other', 'custom_type' => ''])
            ->assertSessionHasErrors('custom_type');

        $this->assertDatabaseCount('course_materials', 0);
    }

    public function test_assignment_cannot_be_used_as_a_type(): void
    {
        // It would fold the upload into the week's assignment block, which
        // does not know how to draw a material.
        $this->upload(['type' => 'other', 'custom_type' => 'Assignment'])
            ->assertSessionHasErrors('custom_type');

        $this->assertDatabaseCount('course_materials', 0);
    }

    public function test_a_named_type_is_capped_in_length(): void
    {
        $this->upload(['type' => 'other', 'custom_type' => str_repeat('a', 80)])
            ->assertSessionHasErrors('custom_type');
    }

    public function test_the_three_built_in_types_still_work(): void
    {
        foreach (['notes', 'tutorial', 'slides'] as $type) {
            $this->upload(['type' => $type])->assertRedirect();

            $this->assertDatabaseHas('course_materials', [
                'course_id' => $this->course->id,
                'type' => $type,
            ]);
        }
    }

    public function test_another_lecturers_course_is_closed(): void
    {
        $theirs = Course::create([
            'code' => 'SPT202',
            'name' => 'Somebody else',
            'department' => 'SPT',
            'lecturer_id' => User::factory()->lecturer('SPT')->create()->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]);

        $this->actingAs($this->lecturer)
            ->post("/lecturer/courses/{$theirs->id}/materials", [
                'title' => 'Not mine',
                'file' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
                'type' => 'other',
                'custom_type' => 'Case Study',
            ])
            // Not found rather than forbidden: the binding is scoped to the
            // lecturer's own courses, so this does not confirm the other
            // course exists.
            ->assertNotFound();
    }
}

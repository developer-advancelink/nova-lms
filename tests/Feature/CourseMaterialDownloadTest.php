<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Materials are stored under a random 40-character name and downloaded under
 * the lecturer's title. These tests pin both halves: that the download carries
 * a meaningful filename, and that serving it still respects department and
 * enrolment rules.
 */
class CourseMaterialDownloadTest extends TestCase
{
    use RefreshDatabase;

    private User $lecturer;
    private User $student;
    private Course $course;
    private CourseMaterial $material;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->lecturer = User::factory()->lecturer('SPT')->create();
        $this->student = User::factory()->student('SPT')->create();

        $this->course = Course::create([
            'code' => 'SPT101', 'name' => 'Module', 'department' => 'SPT',
            'lecturer_id' => $this->lecturer->id,
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31',
        ]);

        Enrollment::create(['user_id' => $this->student->id, 'course_id' => $this->course->id]);

        $path = UploadedFile::fake()->create('5KZtICxrxJlYQvx7ejcGnWVkBcvze6zd0.pdf', 12, 'application/pdf')
            ->store('materials', 'public');

        $this->material = CourseMaterial::create([
            'course_id' => $this->course->id,
            'title' => 'Week 2 — Reading: Normal Forms',
            'type' => 'notes',
            'week' => '2',
            'file_url' => $path,
        ]);
    }

    /* ------------------------------------------------------------------ */

    public function test_the_file_is_served_under_the_lecturers_title(): void
    {
        $response = $this->actingAs($this->student)
            ->get(route('materials.show', $this->material))
            ->assertOk();

        $disposition = $response->headers->get('Content-Disposition');

        // Colon and slash stripped, spaces kept, extension intact. Symfony
        // ASCII-folds the em dash for the legacy filename= parameter and sends
        // the true UTF-8 name in filename*, which is the one browsers use.
        $this->assertStringContainsString('filename="Week 2 - Reading Normal Forms.pdf"', $disposition);
        $this->assertStringContainsString(
            "filename*=utf-8''".rawurlencode('Week 2 — Reading Normal Forms.pdf'),
            $disposition
        );
    }

    public function test_every_format_downloads_including_pdf(): void
    {
        // The link says "Download", so a PDF must not open inline instead.
        $response = $this->actingAs($this->student)->get(route('materials.show', $this->material));

        $this->assertStringStartsWith('attachment;', $response->headers->get('Content-Disposition'));
    }

    public function test_an_office_format_downloads_under_its_title(): void
    {
        $path = UploadedFile::fake()->create('abc123.pptx', 12)->store('materials', 'public');

        $pptx = CourseMaterial::create([
            'course_id' => $this->course->id,
            'title' => 'Lecture 3 Slides',
            'type' => 'slides',
            'file_url' => $path,
        ]);

        $response = $this->actingAs($this->student)->get(route('materials.show', $pptx));

        $this->assertStringContainsString(
            'filename="Lecture 3 Slides.pptx"',
            $response->headers->get('Content-Disposition')
        );
    }

    public function test_a_blank_title_falls_back_to_a_usable_name(): void
    {
        $this->material->update(['title' => '   ']);

        $response = $this->actingAs($this->student)->get(route('materials.show', $this->material));

        // No spaces or specials, so Symfony emits it unquoted.
        $this->assertStringContainsString('filename=material.pdf', $response->headers->get('Content-Disposition'));
    }

    public function test_a_title_cannot_produce_a_hidden_or_traversing_filename(): void
    {
        $this->material->update(['title' => '../../etc/passwd']);

        $response = $this->actingAs($this->student)->get(route('materials.show', $this->material));

        $disposition = $response->headers->get('Content-Disposition');

        $this->assertStringNotContainsString('..', $disposition);
        $this->assertStringNotContainsString('/', $disposition);
    }

    /* ---------------------------------------------------------------------
     | Access — the same rules as the rest of the app
     * ------------------------------------------------------------------ */

    public function test_the_owning_lecturer_and_enrolled_student_can_fetch_it(): void
    {
        $this->actingAs($this->lecturer)->get(route('materials.show', $this->material))->assertOk();
        $this->actingAs($this->student)->get(route('materials.show', $this->material))->assertOk();
    }

    public function test_a_student_in_the_same_department_but_not_enrolled_cannot(): void
    {
        $outsider = User::factory()->student('SPT')->create();

        $this->actingAs($outsider)
            ->get(route('materials.show', $this->material))
            ->assertNotFound();
    }

    public function test_another_departments_users_cannot(): void
    {
        $peLecturer = User::factory()->lecturer('PE')->create();
        $peStudent = User::factory()->student('PE')->create();

        $this->actingAs($peLecturer)->get(route('materials.show', $this->material))->assertNotFound();
        $this->actingAs($peStudent)->get(route('materials.show', $this->material))->assertNotFound();
    }

    public function test_only_the_owning_departments_admin_can_fetch_it(): void
    {
        // The material is SPT's, so SPT's admin may have it.
        $this->actingAs(User::factory()->departmentAdmin('SPT')->create())
            ->get(route('materials.show', $this->material))
            ->assertOk();

        $this->actingAs(User::factory()->departmentAdmin('PE')->create())
            ->get(route('materials.show', $this->material))
            ->assertNotFound();

        // A super admin administers the system, not a department, so course
        // content is not theirs either.
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('materials.show', $this->material))
            ->assertNotFound();
    }

    public function test_a_guest_is_redirected_to_login(): void
    {
        $this->get(route('materials.show', $this->material))->assertRedirect('/login');
    }

    public function test_a_material_whose_file_is_missing_404s(): void
    {
        Storage::disk('public')->delete($this->material->file_url);

        $this->actingAs($this->student)
            ->get(route('materials.show', $this->material))
            ->assertNotFound();
    }
}

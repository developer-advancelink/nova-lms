<?php

namespace Tests\Unit;

use App\Models\CourseMaterial;
use PHPUnit\Framework\TestCase;

/**
 * Materials always download, so the only thing the model derives from the file
 * path is the format badge shown beside the link.
 */
class CourseMaterialTest extends TestCase
{
    private function material(?string $path): CourseMaterial
    {
        return new CourseMaterial(['file_url' => $path]);
    }

    public function test_the_extension_drives_the_format_badge(): void
    {
        $this->assertSame('PDF', $this->material('materials/notes.pdf')->formatLabel());
        $this->assertSame('PPTX', $this->material('materials/slides.pptx')->formatLabel());
        $this->assertSame('DOCX', $this->material('materials/report.docx')->formatLabel());
    }

    public function test_the_extension_check_is_case_insensitive(): void
    {
        // Uploads keep whatever casing the original file had.
        $this->assertSame('pdf', $this->material('materials/NOTES.PDF')->extension());
        $this->assertSame('PDF', $this->material('materials/NOTES.PDF')->formatLabel());
    }

    public function test_a_material_with_no_file_has_no_badge(): void
    {
        $m = $this->material(null);

        $this->assertNull($m->extension());
        $this->assertNull($m->formatLabel());
    }

    public function test_a_path_without_an_extension_has_no_badge(): void
    {
        $m = $this->material('materials/handout');

        $this->assertNull($m->extension());
        $this->assertNull($m->formatLabel());
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The copyright bar, which appears in two places.
 *
 * The student and lecturer dashboards carry a full three-column footer with
 * the bar beneath it; every other screen gets the bar on its own. They read
 * from one partial now, and this is what keeps that true — the company name
 * lives in exactly one file, and a change to it has to reach both.
 */
class FooterTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The symbol is the character, not the &copy; entity. The line moved
     * into lang/ms.json when the footer became translatable, and an entity
     * written there would reach the page as &amp;copy; — Blade escapes what
     * comes back from __(). A literal © renders identically and is what a
     * translator can safely type.
     */
    private function line(): string
    {
        return 'Copyright © '.date('Y').' Advancelink Company. All Rights Reserved.';
    }

    public function test_the_full_dashboard_footer_carries_the_line_and_the_mark(): void
    {
        $student = User::factory()->student('SPT')->create();

        $this->actingAs($student)
            ->get('/dashboard')
            ->assertOk()
            // The three-column footer only appears here, so this is the one
            // route that exercises the other placement at all.
            ->assertSee('Platform Features')
            ->assertSee($this->line(), false)
            ->assertSee('images/advancelink-logo.png', false);
    }

    public function test_the_slim_footer_carries_them_too(): void
    {
        $admin = User::factory()->departmentAdmin('SPT')->create();

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertDontSee('Platform Features')
            ->assertSee($this->line(), false)
            ->assertSee('images/advancelink-logo.png', false);
    }

    public function test_the_year_is_not_hard_coded(): void
    {
        $student = User::factory()->student('SPT')->create();

        // Written as date('Y'), so the bar will not quietly go stale in
        // January. The assertion above pins the wording around it.
        $this->actingAs($student)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Copyright © '.date('Y').' Advancelink Company.', false);
    }

    public function test_the_old_run_together_spelling_is_gone(): void
    {
        $admin = User::factory()->departmentAdmin('SPT')->create();

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertDontSee('AdvancelinkCompany');
    }
}

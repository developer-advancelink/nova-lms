<?php

namespace Tests;

use App\Models\Department;
use Database\Seeders\DepartmentSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
    /**
     * The page's own content, without the chrome around it.
     *
     * assertSee over a whole response was fine while the shared topbar held
     * nothing but a name. The alerts bell carries announcement titles and
     * participants' names on every screen, so a page-wide assertDontSee now
     * answers "is this anywhere on the page", which is a different question
     * from "does this listing show it".
     */
    protected function mainOf(\Illuminate\Testing\TestResponse $response): string
    {
        $body = $response->getContent();
        $start = strpos($body, '<main');

        if ($start === false) {
            return $body;
        }

        $end = strrpos($body, '</main>');

        return $end === false ? substr($body, $start) : substr($body, $start, $end - $start);
    }

    /**
     * Departments are rows rather than enum cases, and the fixtures through
     * this suite ask for them by code — student('SPT'), module in 'PE'. A
     * real database always has some; an empty one would make every
     * department-scoped form offer an empty allow-list and reject
     * everything, which would look like a permissions bug rather than a
     * missing fixture.
     *
     * The cached list is dropped too: tests share one process while
     * RefreshDatabase empties the table between them, so a list left over
     * from the previous test would be a genuinely confusing failure.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Department::forgetCached();

        if (Schema::hasTable('departments')) {
            $this->seed(DepartmentSeeder::class);
        }
    }
}

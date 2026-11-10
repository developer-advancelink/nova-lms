<?php

namespace Tests;

use App\Models\Department;
use Database\Seeders\DepartmentSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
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

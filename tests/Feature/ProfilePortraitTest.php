<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UserGenderSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Which portrait a profile shows.
 *
 * `users.gender` exists for this and nothing else, so what is worth pinning
 * is the mapping to a picture, the fact that an account without one still
 * renders, and that an admin can set it — not any behaviour elsewhere in the
 * app, because there is none.
 */
class ProfilePortraitTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_female_account_shows_the_first_portrait(): void
    {
        $user = User::factory()->student('SPT')->create(['gender' => 'female']);

        $this->actingAs($user)
            ->get('/account')
            ->assertOk()
            ->assertSee('images/avatars/avatar-female.png', false)
            ->assertDontSee('avatar-male.png', false);
    }

    public function test_a_male_account_shows_the_second_portrait(): void
    {
        $user = User::factory()->student('SPT')->create(['gender' => 'male']);

        $this->actingAs($user)
            ->get('/account')
            ->assertOk()
            ->assertSee('images/avatars/avatar-male.png', false)
            ->assertDontSee('avatar-female.png', false);
    }

    public function test_an_account_without_one_gets_the_drawn_placeholder(): void
    {
        $user = User::factory()->student('SPT')->create(['gender' => null]);

        // Not one of the two pictures picked at random, and not an empty
        // box: most accounts will live in this state, so it has to be a
        // deliberate thing to look at.
        $this->actingAs($user)
            ->get('/account')
            ->assertOk()
            // Escaped, unlike the file paths either side of it: the name
            // is a person's and Faker hands out apostrophes, which reach the
            // page as &#039; and used to fail this at random.
            ->assertSee('Placeholder portrait for '.$user->name)
            ->assertDontSee('avatar-female.png', false)
            ->assertDontSee('avatar-male.png', false);
    }

    public function test_an_admin_can_set_the_portrait_when_creating_an_account(): void
    {
        $admin = User::factory()->departmentAdmin('SPT')->create();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Portrait Example',
                'email' => 'portrait.example@nova.edu',
                'role' => 'student',
                'department' => 'SPT',
                'gender' => 'female',
                'password' => 'Qu1etHarbour!42',
                'password_confirmation' => 'Qu1etHarbour!42',
            ])
            ->assertRedirect();

        $this->assertSame('female', User::where('email', 'portrait.example@nova.edu')->first()?->gender);
    }

    public function test_an_admin_can_change_it_later(): void
    {
        $admin = User::factory()->departmentAdmin('SPT')->create();
        $student = User::factory()->student('SPT')->create(['gender' => 'male']);

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $student), [
                'name' => $student->name,
                'email' => $student->email,
                'role' => 'student',
                'department' => 'SPT',
                'gender' => 'female',
            ])
            ->assertRedirect();

        $this->assertSame('female', $student->fresh()->gender);
    }

    public function test_leaving_it_unset_is_allowed(): void
    {
        $admin = User::factory()->departmentAdmin('SPT')->create();

        // Optional on purpose: a portrait is decoration, and refusing to
        // create an account over one would be absurd.
        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'No Portrait',
                'email' => 'no.portrait@nova.edu',
                'role' => 'student',
                'department' => 'SPT',
                'gender' => '',
                'password' => 'Qu1etHarbour!42',
                'password_confirmation' => 'Qu1etHarbour!42',
            ])
            ->assertRedirect();

        $this->assertNull(User::where('email', 'no.portrait@nova.edu')->first()?->gender);
    }

    public function test_a_value_that_is_not_one_of_the_two_is_refused(): void
    {
        $admin = User::factory()->departmentAdmin('SPT')->create();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Bad Portrait',
                'email' => 'bad.portrait@nova.edu',
                'role' => 'student',
                'department' => 'SPT',
                'gender' => 'wizard',
                'password' => 'Qu1etHarbour!42',
                'password_confirmation' => 'Qu1etHarbour!42',
            ])
            ->assertSessionHasErrors('gender');

        $this->assertDatabaseMissing('users', ['email' => 'bad.portrait@nova.edu']);
    }

    public function test_the_list_fills_blanks_but_never_overwrites_a_correction(): void
    {
        // The list says female for this address.
        $blank = User::factory()->student('SPT')->create([
            'email' => 'siti@nova.edu',
            'gender' => null,
        ]);

        // And male for this one — but somebody has already said otherwise
        // through the admin screen, which has to win.
        $corrected = User::factory()->student('SPT')->create([
            'email' => 'rashid@nova.edu',
            'gender' => 'female',
        ]);

        $stranger = User::factory()->student('SPT')->create([
            'email' => 'not.on.the.list@nova.edu',
            'gender' => null,
        ]);

        $this->seed(UserGenderSeeder::class);

        $this->assertSame('female', $blank->fresh()->gender);
        $this->assertSame(
            'female',
            $corrected->fresh()->gender,
            'Re-seeding overwrote a portrait somebody had corrected.'
        );
        $this->assertNull($stranger->fresh()->gender);
    }

    public function test_every_seeded_account_the_list_names_gets_a_portrait(): void
    {
        $this->seed(DatabaseSeeder::class);

        // Keyed by email, so renaming an address in one of the other seeders
        // would quietly stop matching and that person would lose their
        // portrait with nothing failing. This is what notices.
        //
        // Scoped to accounts that actually exist: the list also names four
        // PE students who live only in the working database and are created
        // by no seeder at all, so a fresh database simply has fewer people.
        $missed = User::whereIn('email', UserGenderSeeder::emails())
            ->whereNull('gender')
            ->pluck('email')
            ->all();

        $this->assertSame([], $missed, 'A seeded account the list names has no portrait.');
    }
}

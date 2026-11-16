<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Tests\TestCase;

/**
 * Switching language.
 *
 * The suite runs as the 'mod' tenant (pinned in phpunit.xml), which offers
 * one language. Every test that needs a choice therefore says so in its own
 * config override rather than leaning on whichever profile happens to be
 * deployed — the point of the feature is that the set of languages is a
 * property of the institution, not of the code.
 */
class LocalisationTest extends TestCase
{
    use RefreshDatabase;

    /** Two languages on offer, as the demo profile has. */
    private function bilingual(): void
    {
        config(['tenant.locales' => [
            'en' => 'English',
            'ms' => 'Bahasa Melayu',
        ]]);
    }

    private function student(): User
    {
        $student = User::factory()->student('SPT')->create();

        $course = Course::create([
            'code' => 'SPT101',
            'name' => 'SPT101 module',
            'department' => 'SPT',
            'lecturer_id' => User::factory()->lecturer('SPT')->create()->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]);
        Enrollment::create(['user_id' => $student->id, 'course_id' => $course->id]);

        return $student;
    }

    public function test_the_switcher_is_drawn_when_there_is_a_choice(): void
    {
        $this->bilingual();

        $this->actingAs($this->student())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Bahasa Melayu')
            ->assertSee(route('locale.update'), false);
    }

    public function test_the_switcher_is_absent_when_the_institution_offers_one_language(): void
    {
        // What the Ministry deployment actually has. A menu with a single
        // item is furniture, and the chrome of every screen is the last
        // place to put furniture.
        config(['tenant.locales' => ['en' => 'English']]);

        $this->actingAs($this->student())
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee(route('locale.update'), false);
    }

    public function test_choosing_a_language_persists_it(): void
    {
        $this->bilingual();

        $this->actingAs($this->student())
            ->from('/dashboard')
            ->post(route('locale.update'), ['locale' => 'ms'])
            ->assertRedirect('/dashboard')
            ->assertSessionHas('locale', 'ms');
    }

    public function test_the_chosen_language_is_what_later_pages_render_in(): void
    {
        $this->bilingual();

        $this->actingAs($this->student())
            ->withSession(['locale' => 'ms'])
            ->get('/dashboard')
            ->assertOk()
            // The sidebar, the page title and a panel heading: chrome the
            // every screen carries, so this covers more than one view.
            ->assertSee('Papan Pemuka')
            ->assertSee('Log Keluar')
            ->assertSee('Perlu dibuat');
    }

    public function test_the_document_language_follows_the_choice(): void
    {
        $this->bilingual();

        // Without this a screen reader announces Malay in an English voice.
        $this->actingAs($this->student())
            ->withSession(['locale' => 'ms'])
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('<html lang="ms">', false);
    }

    public function test_a_language_the_institution_does_not_offer_is_refused(): void
    {
        config(['tenant.locales' => ['en' => 'English']]);

        $this->actingAs($this->student())
            ->from('/dashboard')
            ->post(route('locale.update'), ['locale' => 'ms'])
            ->assertSessionHasErrors('locale');

        $this->assertNull(session('locale'));
    }

    public function test_a_stale_choice_falls_back_rather_than_throwing(): void
    {
        // A session left over from when this deployment offered Malay, on a
        // deployment that has since withdrawn it.
        config(['tenant.locales' => ['en' => 'English']]);

        $this->actingAs($this->student())
            ->withSession(['locale' => 'ms'])
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Dashboard');
    }

    public function test_a_guest_can_switch_on_the_sign_in_screen(): void
    {
        $this->bilingual();

        // The route sits outside the auth group on purpose: somebody who
        // cannot read the form yet is exactly who needs this.
        $this->from('/login')
            ->post(route('locale.update'), ['locale' => 'ms'])
            ->assertRedirect('/login')
            ->assertSessionHas('locale', 'ms');

        $this->withSession(['locale' => 'ms'])
            ->get('/login')
            ->assertOk()
            ->assertSee('Selamat kembali');
    }

    public function test_the_role_label_reorders_rather_than_concatenating(): void
    {
        $this->bilingual();
        App::setLocale('ms');

        // "SPT Student" in English, "Pelajar SPT" in Malay. Concatenating
        // the two parts would have produced "SPT Pelajar", which is wrong in
        // a way nobody reading the English would notice.
        $this->assertSame('Pelajar SPT', $this->student()->roleLabel());
    }

    public function test_an_admin_screen_renders_in_malay(): void
    {
        $this->bilingual();

        $this->actingAs(User::factory()->departmentAdmin('SPT')->create())
            ->withSession(['locale' => 'ms'])
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Papan Pemuka')
            ->assertSee('Perlukan perhatian anda')
            ->assertSee('Akaun baharu');
    }

    public function test_a_lecturer_screen_renders_in_malay(): void
    {
        $this->bilingual();

        $this->actingAs(User::factory()->lecturer('SPT')->create())
            ->withSession(['locale' => 'ms'])
            ->get('/lecturer/dashboard')
            ->assertOk()
            ->assertSee('Tindakan pantas')
            ->assertSee('Penghantaran tertunggak');
    }

    public function test_validation_messages_and_field_names_are_translated(): void
    {
        $this->bilingual();

        // Laravel's own messages come from lang/ms/validation.php, and the
        // field names from its 'attributes' array -- without those the
        // message is Malay but names the column, so a person is told that
        // "lecturer_id" wajib diisi.
        $this->actingAs(User::factory()->departmentAdmin('SPT')->create())
            ->withSession(['locale' => 'ms'])
            ->from('/admin/users/create')
            ->post(route('admin.users.store'), [])
            ->assertSessionHasErrors();

        $errors = session('errors')->getBag('default');

        $this->assertSame('nama wajib diisi.', $errors->first('name'));
        $this->assertSame('alamat e-mel wajib diisi.', $errors->first('email'));
    }

    public function test_a_flash_message_is_translated(): void
    {
        $this->bilingual();

        $student = User::factory()->student('SPT')->create();

        $this->actingAs($student)
            ->withSession(['locale' => 'ms'])
            ->patch('/account', [
                'name' => 'Nama Baharu',
                'email' => $student->email,
                'bio' => 'Sedikit tentang saya.',
            ])
            ->assertSessionHas('success', 'Profil berjaya dikemas kini.');
    }

    public function test_the_sign_in_failure_is_translated(): void
    {
        $this->bilingual();

        // Reaches lang/ms/auth.php rather than ms.json: LoginRequest asks
        // for it by its namespaced key.
        $this->withSession(['locale' => 'ms'])
            ->from('/login')
            ->post('/login', ['email' => 'nobody@mindef.gov.bn', 'password' => 'wrong-password'])
            ->assertSessionHasErrors([
                'email' => 'Butiran ini tidak sepadan dengan rekod kami.',
            ]);
    }

    public function test_signing_out_keeps_the_language(): void
    {
        $this->bilingual();

        // The session is invalidated on the way out, which took the choice
        // with it: someone who had just switched to Malay was handed the
        // sign-in screen back in English.
        $this->actingAs($this->student())
            ->withSession(['locale' => 'ms'])
            ->post('/logout')
            ->assertRedirect('/');

        $this->assertSame('ms', session('locale'));
    }

    public function test_this_deployment_ships_offering_both_languages(): void
    {
        // No config override: this reads the profile the suite actually runs
        // as, which phpunit.xml pins to 'mod'. Bahasa Melayu is the national
        // language of Brunei, so the Ministry build offers it too.
        $this->assertSame(
            ['en' => 'English', 'ms' => 'Bahasa Melayu'],
            config('tenant.locales'),
        );
    }

    public function test_the_switcher_is_drawn_without_any_override(): void
    {
        $this->actingAs($this->student())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Bahasa Melayu')
            // English remains the default: an account that has never chosen
            // sees what it has always seen.
            ->assertSee('Dashboard');
    }

    public function test_the_trigger_reads_ml_while_the_locale_stays_ms(): void
    {
        $this->bilingual();

        $response = $this->actingAs($this->student())
            ->withSession(['locale' => 'ms'])
            ->get('/dashboard')
            ->assertOk();

        // What the button shows.
        $response->assertSee('>ML<', false);

        // What everything that matters still uses. 'ml' is Malayalam, so a
        // document claiming it would have a screen reader pronounce Malay
        // with the wrong voice.
        $response->assertSee('<html lang="ms">', false);
        $this->assertSame('ms', session('locale'));
        $this->assertSame('ms', app()->getLocale());
    }

    public function test_every_translated_string_has_a_malay_entry(): void
    {
        $catalogue = json_decode(file_get_contents(base_path('lang/ms.json')), true);

        $this->assertIsArray($catalogue, 'lang/ms.json is not valid JSON.');

        $missing = [];

        foreach ($this->sourceFiles() as $file) {
            $source = file_get_contents($file);

            preg_match_all(
                '/(?:__|trans_choice)\(\s*(?:\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\]|\\\\.)*)")/',
                $source,
                $matches,
                PREG_SET_ORDER,
            );

            foreach ($matches as $match) {
                $key = isset($match[2]) && $match[2] !== ''
                    ? str_replace('\\"', '"', $match[2])
                    : str_replace("\\'", "'", $match[1]);

                // Laravel ships its own files for these.
                if (str_starts_with($key, 'auth.')
                    || str_starts_with($key, 'validation.')
                    || str_starts_with($key, 'passwords.')) {
                    continue;
                }

                if (! array_key_exists($key, $catalogue)) {
                    $missing[$key] = basename($file);
                }
            }
        }

        // A string added to a view without a Malay entry renders in English
        // beside Malay, which looks like a bug rather than a gap. Failing
        // here is cheaper than finding it in front of a room.
        $this->assertSame([], $missing, sprintf(
            "These strings have no entry in lang/ms.json:\n  %s",
            collect($missing)->map(fn ($file, $key) => "{$key}  ({$file})")->implode("\n  "),
        ));
    }

    /** @return list<string> */
    private function sourceFiles(): array
    {
        $files = [];

        foreach ([resource_path('views'), app_path()] as $root) {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
            );

            foreach ($iterator as $file) {
                if ($file->isFile() && $file->getExtension() === 'php') {
                    $files[] = $file->getPathname();
                }
            }
        }

        return $files;
    }
}

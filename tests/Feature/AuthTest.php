<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\GuruSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Jadual 4.13, ujian 01 hingga 03. */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function googleReturns(string $id, string $email, bool $verified = true, string $name = 'Aina Sofea'): void
    {
        $user = (new GoogleUser)->setRaw(['email_verified' => $verified])->map(compact('id', 'email', 'name'));
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->andReturn($user);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    public function test_unknown_email_becomes_murid_and_must_complete_profile(): void
    {
        config(['gamimath.murid_delima_only' => false]);
        $this->googleReturns('g-1', 'Aina@Example.com');

        $this->get('/auth/google/callback')->assertRedirect(route('murid.home'));

        $user = User::sole();
        $this->assertSame([Role::Murid, 'aina@example.com', 'g-1'], [$user->role, $user->email, $user->google_id]);
        $this->assertAuthenticatedAs($user);

        $this->get(route('murid.home'))->assertRedirect(route('murid.profile.edit'));
        $this->put(route('murid.profile.update'), ['year_level' => 2, 'class_name' => ' cempaka '])->assertRedirect(route('murid.home'));
        $this->assertSame('CEMPAKA', $user->fresh()->class_name);
        $this->get(route('murid.home'))->assertOk()->assertSee('Pulau Tambah');
    }

    public function test_approved_email_becomes_guru(): void
    {
        config(['gamimath.guru_emails' => ['cikgu@example.com']]);
        $this->seed(GuruSeeder::class);
        $this->googleReturns('g-9', 'cikgu@example.com', name: 'Cikgu Lim');

        $this->get('/auth/google/callback')->assertRedirect(route('guru.dashboard'));

        $guru = User::sole();
        $this->assertSame([Role::Guru, 'g-9', 'Cikgu Lim'], [$guru->role, $guru->google_id, $guru->name]);
        $this->get(route('guru.dashboard'))->assertOk();
    }

    public function test_delima_murid_id_becomes_murid(): void
    {
        config(['gamimath.murid_delima_only' => true]);
        $this->googleReturns('id-1', 'M-000000000001@moe-dl.edu.my');

        $this->get('/auth/google/callback')->assertRedirect(route('murid.home'));
        $this->assertSame(Role::Murid, User::sole()->role);
    }

    public function test_registered_delima_guru_id_becomes_guru(): void
    {
        config(['gamimath.murid_delima_only' => true, 'gamimath.guru_emails' => ['g-00000001@moe-dl.edu.my']]);
        $this->seed(GuruSeeder::class);
        $this->googleReturns('id-2', 'g-00000001@moe-dl.edu.my');

        $this->get('/auth/google/callback')->assertRedirect(route('guru.dashboard'));
        $this->assertAuthenticatedAs(User::sole());
    }

    public function test_unregistered_delima_guru_id_is_refused_even_when_other_emails_are_allowed(): void
    {
        config(['gamimath.murid_delima_only' => false]);
        $this->googleReturns('id-3', 'g-00000002@moe-dl.edu.my');

        $this->followingRedirects()->get('/auth/google/callback')->assertSee('belum didaftarkan');
        $this->assertGuest();
        $this->assertDatabaseEmpty('users');
    }

    #[DataProvider('nonDelimaEmails')]
    public function test_only_delima_murid_ids_are_accepted_when_required(string $email): void
    {
        config(['gamimath.murid_delima_only' => true]);
        $this->googleReturns('id-4', $email);

        $this->followingRedirects()->get('/auth/google/callback')->assertSee('gunakan ID DELIMa murid');
        $this->assertGuest();
        $this->assertDatabaseEmpty('users');
    }

    /** @return array<string, array{string}> */
    public static function nonDelimaEmails(): array
    {
        return [
            'gmail biasa' => ['aina@gmail.com'],
            'domain tiruan' => ['m-000000000001@moe-dl.edu.my.example.com'],
            'awalan DELIMa pada domain lain' => ['m-000000000001@gmail.com'],
            'awalan lain pada domain DELIMa' => ['aina@moe-dl.edu.my'],
        ];
    }

    public function test_role_cannot_be_set_by_the_user(): void
    {
        $murid = User::factory()->create();
        $this->actingAs($murid)->put(route('murid.profile.update'), ['year_level' => 1, 'class_name' => 'A', 'role' => 'guru']);
        $this->assertSame(Role::Murid, $murid->fresh()->role);
    }

    public function test_unverified_email_cannot_claim_a_guru_account(): void
    {
        User::factory()->guru()->create(['email' => 'cikgu@example.com', 'google_id' => null]);
        $this->googleReturns('g-x', 'cikgu@example.com', verified: false);

        $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionHas('ralat');
        $this->assertGuest();
    }

    public function test_email_linked_to_another_google_account_is_refused(): void
    {
        User::factory()->guru()->create(['email' => 'cikgu@example.com', 'google_id' => 'g-asal']);
        $this->googleReturns('g-lain', 'cikgu@example.com');

        $this->get('/auth/google/callback')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_cancelled_login_shows_a_friendly_message(): void
    {
        $this->followingRedirects()->get('/auth/google/callback?error=access_denied')
            ->assertOk()->assertSee('Log masuk dibatalkan');
        $this->assertGuest();
    }

    public function test_missing_google_credentials_show_a_message(): void
    {
        config(['services.google.client_id' => null]);
        $this->get('/auth/google')->assertRedirect(route('login'))->assertSessionHas('ralat');
    }

    public function test_murid_cannot_open_guru_pages(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/guru/dashboard')->assertRedirect(route('murid.home'));
        $this->get('/guru/topik')->assertRedirect(route('murid.home'));
        $this->post('/guru/topik', [])->assertRedirect(route('murid.home'));
    }

    public function test_guru_cannot_open_murid_pages_and_guests_must_log_in(): void
    {
        $this->get('/guru/dashboard')->assertRedirect(route('login'));
        $this->get('/peta')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->guru()->create())->get('/peta')->assertRedirect(route('guru.dashboard'));
    }

    public function test_demo_login_is_closed_outside_local(): void
    {
        config(['gamimath.demo_login' => true]);
        User::factory()->guru()->create(['email' => 'guru.demo@gamimath.test']);

        $this->get(route('login'))->assertOk()->assertDontSee('Guru demo');
        $this->post('/log-masuk/demo/guru')->assertNotFound();
        $this->assertGuest();
    }

    public function test_logout(): void
    {
        $this->actingAs(User::factory()->create())->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}

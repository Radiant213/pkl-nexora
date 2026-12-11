<?php

namespace Tests\Feature;

use App\Models\User;
use App\Role;
use Database\Seeders\BidangSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use RuntimeException;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_shows_google_login_button_and_redirect_works(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk dengan Google')
            ->assertSee(route('auth.google'));

        Socialite::fake('google');

        $this->get(route('auth.google'))
            ->assertRedirect('https://socialite.fake/google/authorize');
    }

    public function test_whitelisted_google_user_can_login_and_links_google_id_and_avatar(): void
    {
        $user = User::factory()->create([
            'email' => 'afrizanuraini65@gmail.com',
            'google_id' => null,
            'avatar' => null,
            'is_active' => true,
        ]);

        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-uid-1001',
            'email' => 'AfrizaNurAini65@gmail.com',
            'avatar' => 'https://lh3.googleusercontent.com/a/avatar-afriza',
        ]));

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);

        $fresh = $user->fresh();
        $this->assertSame('google-uid-1001', $fresh->google_id);
        $this->assertSame('https://lh3.googleusercontent.com/a/avatar-afriza', $fresh->avatar);
        $this->assertNotNull($fresh->getRememberToken());

        // Login kedua tidak menimpa avatar yang sudah terisi, tetapi tetap memperbarui google_id
        $this->post(route('logout'));

        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-uid-1002',
            'email' => 'afrizanuraini65@gmail.com',
            'avatar' => 'https://lh3.googleusercontent.com/a/avatar-baru',
        ]));

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('dashboard'));

        $fresh->refresh();
        $this->assertSame('google-uid-1002', $fresh->google_id);
        $this->assertSame('https://lh3.googleusercontent.com/a/avatar-afriza', $fresh->avatar);
    }

    public function test_non_whitelisted_google_email_is_rejected(): void
    {
        User::factory()->create(['email' => 'afrizanuraini65@gmail.com']);

        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-uid-outsider',
            'email' => 'penyusup@gmail.com',
            'avatar' => 'https://lh3.googleusercontent.com/a/outsider',
        ]));

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('login');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'penyusup@gmail.com']);
    }

    public function test_inactive_whitelisted_user_is_rejected_on_google_login(): void
    {
        $user = User::factory()->nonaktif()->create([
            'email' => 'ditakiara27@gmail.com',
            'google_id' => null,
        ]);

        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-uid-kiara',
            'email' => 'ditakiara27@gmail.com',
            'avatar' => 'https://lh3.googleusercontent.com/a/kiara',
        ]));

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('login');

        $this->assertGuest();
        $this->assertNull($user->fresh()->google_id);
    }

    public function test_google_callback_handles_oauth_exceptions_gracefully(): void
    {
        Socialite::fake('google', function () {
            throw new RuntimeException('OAuth state invalid');
        });

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_user_seeder_creates_exact_five_whitelist_accounts_with_roles(): void
    {
        $this->seed([BidangSeeder::class, UserSeeder::class]);

        $this->assertSame(5, User::count());

        $expected = [
            ['username' => 'afriza', 'name' => 'Afriza Nur Aini', 'email' => 'afrizanuraini65@gmail.com', 'role' => Role::Peserta->value],
            ['username' => 'ahmad', 'name' => 'Ahmad Syihabullail Fakhrullah', 'email' => 'fakhrulkunn@gmail.com', 'role' => Role::Peserta->value],
            ['username' => 'mikail', 'name' => 'Mikail Zabir Widodo', 'email' => 'mikailzabir@gmail.com', 'role' => Role::Peserta->value],
            ['username' => 'kiara', 'name' => 'Kiara Anindita', 'email' => 'ditakiara27@gmail.com', 'role' => Role::Peserta->value],
            ['username' => 'galang', 'name' => "Galang Ma'ruf Sherinian", 'email' => 'galangmaruff1@gmail.com', 'role' => Role::Admin->value],
        ];

        foreach ($expected as $row) {
            $this->assertDatabaseHas('users', $row);
        }
    }

    public function test_member_with_initial_seed_password_can_set_password_without_current_password(): void
    {
        $this->seed([BidangSeeder::class, UserSeeder::class]);
        $ahmad = User::where('username', 'ahmad')->firstOrFail();

        // Password awal belum diganti: boleh langsung mengatur password baru tanpa current_password
        $this->actingAs($ahmad)->put(route('profile.password'), [
            'password' => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
        ])->assertSessionHas('success');

        $this->assertTrue(Hash::check('passwordbaru123', $ahmad->fresh()->password));

        // Setelah password diganti dari password awal, current_password menjadi wajib
        $this->actingAs($ahmad->fresh())->put(route('profile.password'), [
            'password' => 'passwordlain123',
            'password_confirmation' => 'passwordlain123',
        ])->assertSessionHasErrorsIn('password', 'current_password');

        // Login manual dengan email & password baru tetap berfungsi normal
        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'login' => 'fakhrulkunn@gmail.com',
            'password' => 'passwordbaru123',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($ahmad);
    }

    public function test_only_admin_can_reset_member_password_and_toggle_active_status(): void
    {
        $this->seed([BidangSeeder::class, UserSeeder::class]);
        $admin = User::where('username', 'galang')->firstOrFail();
        $peserta = User::where('username', 'mikail')->firstOrFail();
        $lain = User::where('username', 'kiara')->firstOrFail();

        // Peserta ditolak mengakses aksi manajemen admin
        $this->actingAs($peserta)->put(route('profile.members.reset-password', $lain), [
            'password' => 'hackpassword123',
        ])->assertForbidden();

        $this->actingAs($peserta)->patch(route('profile.members.toggle-active', $lain))
            ->assertForbidden();

        // Admin dapat melihat bagian manajemen anggota di halaman profil
        $this->actingAs($admin)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Manajemen Anggota PKL (Admin)')
            ->assertSee('Pengaturan Jam Kerja');

        // Peserta tidak melihat bagian manajemen admin di halaman profil
        $this->actingAs($peserta)->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('Manajemen Anggota PKL (Admin)');

        // Admin reset password peserta ke password khusus, lalu reset ke password awal
        $this->actingAs($admin)->put(route('profile.members.reset-password', $peserta), [
            'password' => 'sementara123',
        ])->assertSessionHas('success');
        $this->assertTrue(Hash::check('sementara123', $peserta->fresh()->password));

        $this->actingAs($admin)->put(route('profile.members.reset-password', $peserta), [
            'password' => '',
        ])->assertSessionHas('success');
        $this->assertTrue(Hash::check((string) config('pkl.seed_password'), $peserta->fresh()->password));

        // Admin dapat menonaktifkan/mengaktifkan peserta lain, tetapi tidak diri sendiri
        $this->actingAs($admin)->patch(route('profile.members.toggle-active', $admin))
            ->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->is_active);

        $this->actingAs($admin)->patch(route('profile.members.toggle-active', $peserta))
            ->assertSessionHas('success');
        $this->assertFalse($peserta->fresh()->is_active);
    }
}

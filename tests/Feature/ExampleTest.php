<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('presensi.index'))->assertRedirect(route('login'));
        $this->get(route('logbooks.index'))->assertRedirect(route('login'));
    }

    public function test_member_can_login_with_username_or_email_and_logout(): void
    {
        $anggota = User::factory()->create([
            'username' => 'afriza',
            'email' => 'afriza@example.com',
            'password' => 'rahasia123',
        ]);

        $this->post(route('login.store'), [
            'login' => 'afriza',
            'password' => 'rahasia123',
        ])->assertRedirect(route('dashboard'))->assertSessionMissing('success');

        $this->assertAuthenticatedAs($anggota);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post(route('login.store'), [
            'login' => 'afriza@example.com',
            'password' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($anggota);
    }

    public function test_public_registration_and_admin_routes_do_not_exist(): void
    {
        $this->get('/register')->assertNotFound();
        $this->get('/admin/peserta')->assertNotFound();
        $this->get('/lupa-kata-sandi')->assertRedirect('/login');
        $this->get('/reset-password/sample-token')->assertNotFound();

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Lupa Kata Sandi?');
    }

    public function test_dashboard_and_profile_update_locks_bidang_to_aplikasi_informatika(): void
    {
        $bidangList = Bidang::daftarResmi();
        $this->assertCount(4, $bidangList);
        $aptika = Bidang::default();
        $this->assertSame('Bidang Aplikasi Informatika', $aptika->nama_bidang);

        $sekretariat = $bidangList->firstWhere('nama_bidang', 'Sekretariat');
        $anggota = User::factory()->create(['name' => 'Kiara Anindita']);

        $this->actingAs($anggota)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Kiara Anindita')
            ->assertSee('modal-checkin');

        $this->actingAs($anggota)->put(route('profile.update'), [
            'name' => 'Kiara Anindita',
            'username' => 'kiara_baru',
            'email' => $anggota->email,
            'bidang_id' => $sekretariat->id,
            'tanggal_terdaftar' => '2026-12-09',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $anggota->id,
            'username' => 'kiara_baru',
            'bidang_id' => $aptika->id,
            'tanggal_terdaftar' => '2026-12-09 00:00:00',
        ]);

        $this->actingAs($anggota->fresh())->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('kiara_baru')
            ->assertSee('09 Desember 2026')
            ->assertSee('Bidang Aplikasi Informatika (APTIKA)');
    }

    public function test_profile_update_rejects_duplicate_username(): void
    {
        $anggotaA = User::factory()->create(['username' => 'afriza']);
        $anggotaB = User::factory()->create(['username' => 'galang']);

        $this->actingAs($anggotaB)->put(route('profile.update'), [
            'name' => $anggotaB->name,
            'username' => 'afriza',
            'email' => $anggotaB->email,
            'bidang_id' => $anggotaB->bidang_id,
            'tanggal_terdaftar' => '2026-12-09',
        ])->assertSessionHasErrors('username');

        $this->assertDatabaseHas('users', [
            'id' => $anggotaB->id,
            'username' => 'galang',
        ]);
    }
}

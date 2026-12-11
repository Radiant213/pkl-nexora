<?php

namespace Tests\Feature;

use App\Models\Logbook;
use App\Models\Note;
use App\Models\Presence;
use App\Models\User;
use App\StatusPresensi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CalendarTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_guest_cannot_access_kalender(): void
    {
        $this->get(route('kalender.index'))->assertRedirect(route('login'));
    }

    public function test_kalender_displays_monthly_grid_indicators_and_day_details(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 11, 10, 0, 0, 'Asia/Jakarta'));

        $afriza = User::factory()->create(['name' => 'Afriza Nur Aini']);
        $ahmad = User::factory()->create(['name' => 'Ahmad Syihabullail']);
        $galang = User::factory()->admin()->create(['name' => "Galang Ma'ruf"]);

        Presence::factory()->for($afriza)->create([
            'tanggal' => '2026-12-11',
            'jam_masuk' => '07:10:00',
            'jam_pulang' => '14:05:00',
            'foto_masuk' => 'presensi/afriza-in.webp',
            'foto_pulang' => 'presensi/afriza-out.webp',
            'status' => StatusPresensi::Hadir,
        ]);

        Presence::factory()->for($ahmad)->status(StatusPresensi::Izin)->create([
            'tanggal' => '2026-12-11',
            'keterangan' => 'Urusan kampus',
        ]);

        Logbook::factory()->for($afriza)->create([
            'tanggal' => '2026-12-11',
            'judul_kegiatan' => 'Integrasi kalender PKL',
            'foto' => 'logbooks/kalender.webp',
            'status' => 'Selesai',
        ]);

        Logbook::factory()->for($galang)->create([
            'tanggal' => '2027-01-05',
            'judul_kegiatan' => 'Kegiatan Januari 2027',
        ]);

        Note::factory()->for($galang)->pinned()->create([
            'judul' => 'Catatan 11 Desember',
            'isi' => 'Rapat evaluasi sore hari',
            'kategori' => 'Penting',
            'created_at' => Carbon::create(2026, 12, 11, 9, 30, 0, 'Asia/Jakarta'),
        ]);

        $response = $this->actingAs($afriza)->get(route('kalender.index'))
            ->assertOk()
            ->assertSee('Desember 2026')
            ->assertSee('Hari Ini')
            ->assertSee('Integrasi kalender PKL')
            ->assertSee('Catatan 11 Desember')
            ->assertSee('Urusan kampus')
            ->assertSee('afriza-in.webp')
            ->assertSee('afriza-out.webp')
            ->assertSee('kalender.webp')
            ->assertDontSee('Kegiatan Januari 2027');

        // Navigasi ke bulan Januari 2027
        $this->actingAs($afriza)->get(route('kalender.index', ['bulan' => '2027-01']))
            ->assertOk()
            ->assertSee('Januari 2027')
            ->assertSee('Kegiatan Januari 2027')
            ->assertDontSee('Integrasi kalender PKL');

        // Filter anggota opsional pada bulan Desember 2026
        $this->actingAs($afriza)->get(route('kalender.index', ['bulan' => '2026-12', 'user_id' => $afriza->id]))
            ->assertOk()
            ->assertSee('Integrasi kalender PKL')
            ->assertDontSee('Urusan kampus')
            ->assertDontSee('Catatan 11 Desember');

        $this->assertNotNull($response);
    }
}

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

    public function test_kalender_shows_shared_notes_and_only_logged_in_users_private_notes(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 14, 10, 0, 0, 'Asia/Jakarta'));

        $afriza = User::factory()->create(['name' => 'Afriza']);
        $ahmad = User::factory()->create(['name' => 'Ahmad']);
        $galang = User::factory()->admin()->create(['name' => 'Galang']);

        Note::factory()->for($ahmad)->create([
            'judul' => 'Catatan Tim Harian',
            'isi' => 'Info tim bersama',
            'visibility' => Note::VISIBILITY_SHARED,
            'created_at' => Carbon::create(2026, 12, 14, 8, 30, 0, 'Asia/Jakarta'),
        ]);

        Note::factory()->for($afriza)->private()->create([
            'judul' => 'Catatan Pribadi Afriza',
            'isi' => 'Refleksi pribadi Afriza',
            'created_at' => Carbon::create(2026, 12, 14, 9, 15, 0, 'Asia/Jakarta'),
        ]);

        Note::factory()->for($ahmad)->private()->create([
            'judul' => 'Catatan Pribadi Ahmad',
            'isi' => 'Rahasia pribadi Ahmad',
            'created_at' => Carbon::create(2026, 12, 14, 9, 45, 0, 'Asia/Jakarta'),
        ]);

        // Pemilik melihat Catatan Tim + Catatan Pribadinya sendiri (total 2), tapi tidak melihat milik Ahmad
        $ownerResponse = $this->actingAs($afriza)->get(route('kalender.index', ['bulan' => '2026-12']))
            ->assertOk()
            ->assertSee('Catatan Tim Harian')
            ->assertSee('Catatan Pribadi Afriza')
            ->assertDontSee('Catatan Pribadi Ahmad');

        $ownerDay = collect($ownerResponse->viewData('days'))->firstWhere('date', '2026-12-14');
        $ownerDetails = $ownerResponse->viewData('dayDetails')['2026-12-14']['notes'];
        $this->assertSame(2, $ownerDay['noteCount']);
        $this->assertCount(2, $ownerDetails);

        $privateEntry = collect($ownerDetails)->firstWhere('judul', 'Catatan Pribadi Afriza');
        $sharedEntry = collect($ownerDetails)->firstWhere('judul', 'Catatan Tim Harian');
        $this->assertTrue($privateEntry['isPrivate']);
        $this->assertFalse($sharedEntry['isPrivate']);

        // Admin hanya melihat Catatan Tim (total 1), catatan pribadi Afriza & Ahmad tidak muncul
        $adminResponse = $this->actingAs($galang)->get(route('kalender.index', ['bulan' => '2026-12']))
            ->assertOk()
            ->assertSee('Catatan Tim Harian')
            ->assertDontSee('Catatan Pribadi Afriza')
            ->assertDontSee('Catatan Pribadi Ahmad');

        $adminDay = collect($adminResponse->viewData('days'))->firstWhere('date', '2026-12-14');
        $this->assertSame(1, $adminDay['noteCount']);

        // Admin memfilter kalender berdasarkan user Afriza -> catatan pribadi Afriza tetap tersembunyi
        $adminFiltered = $this->actingAs($galang)->get(route('kalender.index', ['bulan' => '2026-12', 'user_id' => $afriza->id]))
            ->assertOk()
            ->assertDontSee('Catatan Pribadi Afriza')
            ->assertDontSee('Catatan Pribadi Ahmad');

        $filteredDay = collect($adminFiltered->viewData('days'))->firstWhere('date', '2026-12-14');
        $this->assertSame(0, $filteredDay['noteCount']);
    }
}

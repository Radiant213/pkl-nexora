<?php

namespace Tests\Feature;

use App\Models\Presence;
use App\Models\Setting;
use App\Models\User;
use App\StatusPresensi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PresensiTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_member_can_check_in_on_time_and_check_out_once(): void
    {
        Setting::simpan(['jam_masuk' => '07:30', 'toleransi_terlambat' => 0]);
        Carbon::setTestNow(Carbon::create(2026, 12, 10, 7, 15, 0, 'Asia/Jakarta'));

        $anggota = User::factory()->create();

        $this->actingAs($anggota)->post(route('presensi.check-out'))->assertSessionHas('error');

        $this->actingAs($anggota)->post(route('presensi.check-in'))->assertSessionHas('success');

        $presensi = Presence::where('user_id', $anggota->id)->firstOrFail();
        $this->assertSame(StatusPresensi::Hadir, $presensi->status);
        $this->assertSame('07:15', $presensi->jamMasukSingkat());

        // Cegah presensi ganda
        $this->actingAs($anggota)->post(route('presensi.check-in'))->assertSessionHas('error');
        $this->assertSame(1, Presence::where('user_id', $anggota->id)->count());

        // Check-out
        Carbon::setTestNow(Carbon::create(2026, 12, 10, 16, 0, 0, 'Asia/Jakarta'));
        $this->actingAs($anggota)->post(route('presensi.check-out'))->assertSessionHas('success');
        $this->assertSame('16:00', $presensi->fresh()->jamPulangSingkat());

        // Check-out kedua ditolak
        $this->actingAs($anggota)->post(route('presensi.check-out'))->assertSessionHas('error');
    }

    public function test_check_in_after_configured_jam_masuk_is_terlambat(): void
    {
        $peserta = User::factory()->create();
        $admin = User::factory()->admin()->create();

        // Peserta biasa tidak boleh mengubah pengaturan jam kerja bersama
        $this->actingAs($peserta)->put(route('presensi.pengaturan'), [
            'jam_masuk' => '07:30',
            'jam_pulang' => '16:00',
            'toleransi_terlambat' => 10,
        ])->assertForbidden();

        // Admin dapat mengubah pengaturan jam kerja bersama
        $this->actingAs($admin)->put(route('presensi.pengaturan'), [
            'jam_masuk' => '07:30',
            'jam_pulang' => '16:00',
            'toleransi_terlambat' => 10,
        ])->assertSessionHas('success');

        Carbon::setTestNow(Carbon::create(2026, 12, 10, 7, 45, 0, 'Asia/Jakarta'));

        $this->actingAs($peserta)->post(route('presensi.check-in'))->assertSessionHas('success');

        $this->assertDatabaseHas('presences', [
            'user_id' => $peserta->id,
            'status' => StatusPresensi::Terlambat->value,
        ]);
    }

    public function test_member_can_record_izin_and_only_edit_own_presence(): void
    {
        $anggotaA = User::factory()->create(['name' => 'Ahmad']);
        $anggotaB = User::factory()->create(['name' => 'Mikail']);

        $this->actingAs($anggotaA)->post(route('presensi.status'), [
            'tanggal' => today()->toDateString(),
            'status' => 'Sakit',
            'keterangan' => 'Demam dan istirahat',
        ])->assertRedirect(route('presensi.index'));

        $presensiA = Presence::where('user_id', $anggotaA->id)->firstOrFail();

        // Anggota lain bisa melihat tetapi tidak bisa mengedit
        $this->actingAs($anggotaB)->get(route('presensi.index'))
            ->assertOk()
            ->assertSee('Ahmad')
            ->assertSee('Demam dan istirahat');

        $this->actingAs($anggotaB)->get(route('presensi.edit', $presensiA))->assertForbidden();
        $this->actingAs($anggotaB)->put(route('presensi.update', $presensiA), [
            'status' => 'Izin',
            'keterangan' => 'Diubah orang lain',
        ])->assertForbidden();

        // Pemilik bisa mengedit miliknya sendiri
        $this->actingAs($anggotaA)->put(route('presensi.update', $presensiA), [
            'status' => 'Izin',
            'keterangan' => 'Keperluan keluarga',
        ])->assertRedirect(route('presensi.index'));

        $this->assertDatabaseHas('presences', [
            'id' => $presensiA->id,
            'status' => 'Izin',
            'keterangan' => 'Keperluan keluarga',
        ]);
    }

    public function test_presensi_index_filters_by_member_and_renders_photo_thumbnails_and_locked_bidang(): void
    {
        $anggotaA = User::factory()->create(['name' => 'Afriza']);
        $anggotaB = User::factory()->create(['name' => 'Kiara']);

        Presence::factory()->for($anggotaA)->create([
            'keterangan' => 'Hadir Afriza',
            'foto_masuk' => 'presensi/masuk-a.webp',
            'foto_pulang' => 'presensi/pulang-a.webp',
        ]);
        Presence::factory()->for($anggotaB)->create(['keterangan' => 'Hadir Kiara']);

        $this->actingAs($anggotaA)
            ->get(route('presensi.index', ['user_id' => $anggotaA->id]))
            ->assertOk()
            ->assertSee('Bidang Aplikasi Informatika (APTIKA)')
            ->assertSee('Hadir Afriza')
            ->assertSee('masuk-a.webp')
            ->assertSee('pulang-a.webp')
            ->assertDontSee('Hadir Kiara');
    }

    public function test_presensi_index_filters_by_pkl_periode(): void
    {
        $anggota = User::factory()->create();

        Presence::factory()->for($anggota)->create(['tanggal' => '2026-12-10', 'keterangan' => 'Presensi Des 2026']);
        Presence::factory()->for($anggota)->create(['tanggal' => '2025-12-10', 'keterangan' => 'Presensi Des 2025']);
        Presence::factory()->for($anggota)->create(['tanggal' => '2027-03-05', 'keterangan' => 'Presensi Mar 2027']);

        $this->actingAs($anggota)
            ->get(route('presensi.index', ['periode' => '2026-12']))
            ->assertOk()
            ->assertSee('Presensi Des 2026')
            ->assertDontSee('Presensi Des 2025')
            ->assertDontSee('Presensi Mar 2027');
    }

    public function test_admin_can_edit_and_delete_stuck_presence_while_peserta_cannot_delete(): void
    {
        $peserta = User::factory()->create(['name' => 'Mikail']);
        $admin = User::factory()->admin()->create(['name' => 'Galang']);

        $presence = Presence::factory()->for($peserta)->create([
            'status' => StatusPresensi::Hadir,
            'jam_masuk' => '07:20:00',
            'jam_pulang' => null,
        ]);

        $this->actingAs($peserta)->delete(route('presensi.destroy', $presence))->assertForbidden();

        $this->actingAs($admin)->get(route('presensi.edit', $presence))->assertOk();

        $this->actingAs($admin)->put(route('presensi.update', $presence), [
            'status' => StatusPresensi::Terlambat->value,
            'jam_masuk' => '07:45',
            'jam_pulang' => '16:05',
            'keterangan' => 'Koreksi jam oleh admin',
        ])->assertRedirect(route('presensi.index'));

        $this->assertDatabaseHas('presences', [
            'id' => $presence->id,
            'user_id' => $peserta->id,
            'status' => StatusPresensi::Terlambat->value,
            'jam_masuk' => '07:45:00',
            'jam_pulang' => '16:05:00',
            'keterangan' => 'Koreksi jam oleh admin',
        ]);

        $this->actingAs($admin)->delete(route('presensi.destroy', $presence))
            ->assertRedirect(route('presensi.index'));

        $this->assertModelMissing($presence);
    }

    public function test_default_work_hours_are_0715_to_1400_and_late_checkin_records_minutes(): void
    {
        $this->assertSame('07:15', Setting::jamMasuk());
        $this->assertSame('14:00', Setting::jamPulang());
        $this->assertSame(0, Setting::toleransiTerlambat());

        Storage::fake('public');
        $anggota = User::factory()->create();

        Carbon::setTestNow(Carbon::create(2026, 12, 11, 7, 40, 0, 'Asia/Jakarta'));

        $fotoMasuk = UploadedFile::fake()->image('masuk.jpg', 600, 400);

        $this->actingAs($anggota)->post(route('presensi.check-in'), [
            'foto_masuk' => $fotoMasuk,
        ])->assertSessionHas('success');

        $presensi = Presence::where('user_id', $anggota->id)->firstOrFail();
        $this->assertSame(StatusPresensi::Terlambat, $presensi->status);
        $this->assertSame('Terlambat 25 menit', $presensi->keterangan);
        $this->assertNotNull($presensi->foto_masuk);
        Storage::disk('public')->assertExists($presensi->foto_masuk);
    }

    public function test_checkout_rejected_before_1400_and_allowed_from_1400_with_photo_upload(): void
    {
        Storage::fake('public');
        $anggota = User::factory()->create();
        $admin = User::factory()->admin()->create();

        Carbon::setTestNow(Carbon::create(2026, 12, 11, 7, 10, 0, 'Asia/Jakarta'));
        $this->actingAs($anggota)->post(route('presensi.check-in'))->assertSessionHas('success');

        // Sebelum jam 14:00 check-out ditolak dengan pesan ramah dan foto tidak tersimpan
        Carbon::setTestNow(Carbon::create(2026, 12, 11, 13, 59, 0, 'Asia/Jakarta'));
        $fotoTerlaluAwal = UploadedFile::fake()->image('awal.jpg', 400, 300);

        $this->actingAs($anggota)->post(route('presensi.check-out'), [
            'foto_pulang' => $fotoTerlaluAwal,
        ])->assertSessionHas('error');

        $presensi = Presence::where('user_id', $anggota->id)->firstOrFail();
        $this->assertNull($presensi->jam_pulang);
        $this->assertNull($presensi->foto_pulang);
        $this->assertSame([], Storage::disk('public')->allFiles('presensi'));

        // Mulai pukul 14:00 ke atas check-out dengan foto berhasil
        Carbon::setTestNow(Carbon::create(2026, 12, 11, 14, 0, 0, 'Asia/Jakarta'));
        $fotoPulang = UploadedFile::fake()->image('pulang.webp', 800, 600);

        $this->actingAs($anggota)->post(route('presensi.check-out'), [
            'foto_pulang' => $fotoPulang,
        ])->assertSessionHas('success');

        $presensi->refresh();
        $this->assertSame('14:00', $presensi->jamPulangSingkat());
        $this->assertNotNull($presensi->foto_pulang);
        Storage::disk('public')->assertExists($presensi->foto_pulang);

        // Hapus presensi oleh admin ikut membersihkan foto di storage
        $pathPulang = $presensi->foto_pulang;
        $this->actingAs($admin)->delete(route('presensi.destroy', $presensi))
            ->assertRedirect(route('presensi.index'));

        Storage::disk('public')->assertMissing($pathPulang);
    }

    public function test_checkout_validates_photo_is_image_and_max_2048_kb(): void
    {
        Storage::fake('public');
        $anggota = User::factory()->create();

        Carbon::setTestNow(Carbon::create(2026, 12, 11, 7, 10, 0, 'Asia/Jakarta'));
        $this->actingAs($anggota)->post(route('presensi.check-in'));

        Carbon::setTestNow(Carbon::create(2026, 12, 11, 14, 15, 0, 'Asia/Jakarta'));

        $this->actingAs($anggota)->post(route('presensi.check-out'), [
            'foto_pulang' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('foto_pulang');

        $this->actingAs($anggota)->post(route('presensi.check-out'), [
            'foto_pulang' => UploadedFile::fake()->create('terlalu-besar.jpg', 2500, 'image/jpeg'),
        ])->assertSessionHasErrors('foto_pulang');

        $this->assertNull($anggota->presensiHariIni()->first()->jam_pulang);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\Logbook;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LogbookTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_members_can_view_all_logbooks_but_only_owner_can_modify(): void
    {
        $anggotaA = User::factory()->create(['name' => 'Afriza']);
        $anggotaB = User::factory()->create(['name' => 'Galang']);

        $milikA = Logbook::factory()->for($anggotaA)->create(['judul_kegiatan' => 'Tugas Afriza']);
        $milikB = Logbook::factory()->for($anggotaB)->create(['judul_kegiatan' => 'Tugas Galang']);

        // Transparan: Afriza dapat melihat logbook Galang
        $this->actingAs($anggotaA)
            ->get(route('logbooks.index'))
            ->assertOk()
            ->assertSee('Tugas Afriza')
            ->assertSee('Tugas Galang');

        // Backend menolak edit & hapus milik anggota lain
        $this->actingAs($anggotaA)->get(route('logbooks.edit', $milikB))->assertForbidden();
        $this->actingAs($anggotaA)->put(route('logbooks.update', $milikB), [
            'tanggal' => today()->toDateString(),
            'bidang_id' => $milikB->bidang_id,
            'judul_kegiatan' => 'Diubah ilegal',
            'deskripsi_kegiatan' => 'Tidak boleh',
            'status' => 'Selesai',
        ])->assertForbidden();
        $this->actingAs($anggotaA)->delete(route('logbooks.destroy', $milikB))->assertForbidden();

        // Pemilik bisa edit miliknya sendiri
        $this->actingAs($anggotaA)->get(route('logbooks.edit', $milikA))->assertOk();
    }

    public function test_store_locks_bidang_to_aplikasi_informatika_and_ignores_spoofed_user_id(): void
    {
        $anggota = User::factory()->create();
        $anggotaLain = User::factory()->create();
        $aptika = Bidang::default();
        $ikp = Bidang::daftarResmi()->firstWhere('nama_bidang', 'Bidang Informasi dan Komunikasi Publik');

        $this->actingAs($anggota)->post(route('logbooks.store'), [
            'user_id' => $anggotaLain->id,
            'tanggal' => today()->toDateString(),
            'bidang_id' => $ikp->id,
            'judul_kegiatan' => 'Liputan kegiatan dinas',
            'deskripsi_kegiatan' => 'Dokumentasi dan publikasi berita.',
            'status' => 'Selesai',
        ])->assertRedirect(route('logbooks.index'))->assertSessionHas('success');

        $this->assertDatabaseHas('logbooks', [
            'user_id' => $anggota->id,
            'bidang_id' => $aptika->id,
            'judul_kegiatan' => 'Liputan kegiatan dinas',
        ]);
    }

    public function test_index_filters_by_member_and_keyword_and_displays_locked_bidang(): void
    {
        $anggotaA = User::factory()->create(['name' => 'Afriza']);
        $anggotaB = User::factory()->create(['name' => 'Kiara']);

        Logbook::factory()->for($anggotaA)->create([
            'judul_kegiatan' => 'Build API',
        ]);
        Logbook::factory()->for($anggotaB)->create([
            'judul_kegiatan' => 'Surat masuk',
        ]);

        $this->actingAs($anggotaA)
            ->get(route('logbooks.index', ['user_id' => $anggotaB->id]))
            ->assertOk()
            ->assertSee('Bidang Aplikasi Informatika (APTIKA)')
            ->assertSee('Surat masuk')
            ->assertDontSee('Build API');

        $this->actingAs($anggotaA)
            ->get(route('logbooks.index', ['search' => 'Build']))
            ->assertOk()
            ->assertSee('Build API')
            ->assertDontSee('Surat masuk');
    }

    public function test_owner_can_update_and_delete_own_logbook(): void
    {
        $anggota = User::factory()->create();
        $logbook = Logbook::factory()->for($anggota)->proses()->create();
        $aptika = Bidang::default();
        $sekretariat = Bidang::daftarResmi()->firstWhere('nama_bidang', 'Sekretariat');

        $this->actingAs($anggota)->put(route('logbooks.update', $logbook), [
            'tanggal' => today()->toDateString(),
            'bidang_id' => $sekretariat->id,
            'judul_kegiatan' => 'Judul diperbarui',
            'deskripsi_kegiatan' => 'Deskripsi diperbarui',
            'status' => 'Selesai',
        ])->assertRedirect(route('logbooks.index'));

        $this->assertDatabaseHas('logbooks', [
            'id' => $logbook->id,
            'bidang_id' => $aptika->id,
            'judul_kegiatan' => 'Judul diperbarui',
            'status' => 'Selesai',
        ]);

        $this->actingAs($anggota)->delete(route('logbooks.destroy', $logbook))
            ->assertRedirect(route('logbooks.index'));

        $this->assertModelMissing($logbook);
    }

    public function test_index_filters_by_pkl_periode_without_mixing_years(): void
    {
        $anggota = User::factory()->create();

        Logbook::factory()->for($anggota)->create(['tanggal' => '2026-12-10', 'judul_kegiatan' => 'Kegiatan Des 2026']);
        Logbook::factory()->for($anggota)->create(['tanggal' => '2025-12-10', 'judul_kegiatan' => 'Kegiatan Des 2025']);
        Logbook::factory()->for($anggota)->create(['tanggal' => '2027-01-15', 'judul_kegiatan' => 'Kegiatan Jan 2027']);
        Logbook::factory()->for($anggota)->create(['tanggal' => '2027-04-01', 'judul_kegiatan' => 'Kegiatan Apr 2027']);

        // Semua Periode menampilkan seluruh data
        $this->actingAs($anggota)->get(route('logbooks.index'))
            ->assertOk()
            ->assertSee('Kegiatan Des 2026')
            ->assertSee('Kegiatan Des 2025')
            ->assertSee('Kegiatan Jan 2027')
            ->assertSee('Kegiatan Apr 2027');

        // Desember 2026 tidak tertukar dengan Desember 2025, Januari 2027, atau April 2027
        $this->actingAs($anggota)->get(route('logbooks.index', ['periode' => '2026-12']))
            ->assertOk()
            ->assertSee('Kegiatan Des 2026')
            ->assertDontSee('Kegiatan Des 2025')
            ->assertDontSee('Kegiatan Jan 2027')
            ->assertDontSee('Kegiatan Apr 2027');

        // April 2027 termasuk periode PKL aktif
        $this->actingAs($anggota)->get(route('logbooks.index', ['periode' => '2027-04']))
            ->assertOk()
            ->assertSee('Kegiatan Apr 2027')
            ->assertDontSee('Kegiatan Des 2026');

        // Periode di luar masa PKL ditolak
        $this->actingAs($anggota)->get(route('logbooks.index', ['periode' => '2026-05']))
            ->assertSessionHasErrors('periode');
    }

    public function test_admin_can_edit_and_delete_stuck_logbook_of_another_member(): void
    {
        $peserta = User::factory()->create(['name' => 'Afriza']);
        $admin = User::factory()->admin()->create(['name' => 'Galang']);
        $logbook = Logbook::factory()->for($peserta)->create(['judul_kegiatan' => 'Logbook nyangkut']);

        $this->actingAs($admin)->get(route('logbooks.edit', $logbook))->assertOk();

        $this->actingAs($admin)->put(route('logbooks.update', $logbook), [
            'tanggal' => today()->toDateString(),
            'bidang_id' => $logbook->bidang_id,
            'judul_kegiatan' => 'Logbook diperbaiki admin',
            'deskripsi_kegiatan' => 'Sudah dibersihkan',
            'status' => 'Selesai',
        ])->assertRedirect(route('logbooks.index'));

        $this->assertDatabaseHas('logbooks', [
            'id' => $logbook->id,
            'user_id' => $peserta->id,
            'judul_kegiatan' => 'Logbook diperbaiki admin',
        ]);

        $this->actingAs($admin)->delete(route('logbooks.destroy', $logbook))
            ->assertRedirect(route('logbooks.index'));

        $this->assertModelMissing($logbook);
    }

    public function test_logbook_crud_handles_photo_upload_replacement_print_toggle_and_cleanup(): void
    {
        Storage::fake('public');
        $anggota = User::factory()->create();

        // Tolak file non-gambar / terlalu besar
        $this->actingAs($anggota)->post(route('logbooks.store'), [
            'tanggal' => today()->toDateString(),
            'judul_kegiatan' => 'File tidak valid',
            'deskripsi_kegiatan' => 'Harus ditolak',
            'status' => 'Selesai',
            'foto' => UploadedFile::fake()->create('file.pdf', 50, 'application/pdf'),
        ])->assertSessionHasErrors('foto');

        // Simpan logbook dengan foto
        $fotoAwal = UploadedFile::fake()->image('kegiatan-1.jpg', 640, 480);
        $this->actingAs($anggota)->post(route('logbooks.store'), [
            'tanggal' => today()->toDateString(),
            'judul_kegiatan' => 'Rapat koordinasi APTIKA',
            'deskripsi_kegiatan' => 'Dokumentasi rapat bersama pembimbing.',
            'status' => 'Selesai',
            'foto' => $fotoAwal,
        ])->assertRedirect(route('logbooks.index'));

        $logbook = Logbook::where('judul_kegiatan', 'Rapat koordinasi APTIKA')->firstOrFail();
        $pathAwal = $logbook->foto;
        $this->assertNotNull($pathAwal);
        Storage::disk('public')->assertExists($pathAwal);

        // Index & Cetak menampilkan foto; parameter tampilkan_foto=0 menyembunyikan foto
        $this->actingAs($anggota)->get(route('logbooks.index'))
            ->assertOk()
            ->assertSee($logbook->fotoUrl());

        $this->actingAs($anggota)->get(route('logbooks.cetak'))
            ->assertOk()
            ->assertSee($logbook->fotoUrl());

        $this->actingAs($anggota)->get(route('logbooks.cetak', ['tampilkan_foto' => 0]))
            ->assertOk()
            ->assertDontSee($logbook->fotoUrl());

        // Ganti foto -> foto lama terhapus
        $fotoBaru = UploadedFile::fake()->image('kegiatan-2.webp', 640, 480);
        $this->actingAs($anggota)->put(route('logbooks.update', $logbook), [
            'tanggal' => today()->toDateString(),
            'judul_kegiatan' => 'Rapat koordinasi APTIKA',
            'deskripsi_kegiatan' => 'Foto diperbarui.',
            'status' => 'Selesai',
            'foto' => $fotoBaru,
        ])->assertRedirect(route('logbooks.index'));

        $pathBaru = $logbook->fresh()->foto;
        $this->assertNotSame($pathAwal, $pathBaru);
        Storage::disk('public')->assertMissing($pathAwal);
        Storage::disk('public')->assertExists($pathBaru);

        // Hapus foto via opsi hapus_foto -> file terhapus
        $this->actingAs($anggota)->put(route('logbooks.update', $logbook), [
            'tanggal' => today()->toDateString(),
            'judul_kegiatan' => 'Rapat koordinasi APTIKA',
            'deskripsi_kegiatan' => 'Tanpa foto.',
            'status' => 'Selesai',
            'hapus_foto' => '1',
        ])->assertRedirect(route('logbooks.index'));

        $this->assertNull($logbook->fresh()->foto);
        Storage::disk('public')->assertMissing($pathBaru);

        // Upload foto lalu hapus logbook -> foto terhapus otomatis
        $fotoAkhir = UploadedFile::fake()->image('kegiatan-3.jpg', 400, 300);
        $this->actingAs($anggota)->put(route('logbooks.update', $logbook), [
            'tanggal' => today()->toDateString(),
            'judul_kegiatan' => 'Rapat koordinasi APTIKA',
            'deskripsi_kegiatan' => 'Dengan foto akhir.',
            'status' => 'Selesai',
            'foto' => $fotoAkhir,
        ])->assertRedirect(route('logbooks.index'));

        $pathAkhir = $logbook->fresh()->foto;
        Storage::disk('public')->assertExists($pathAkhir);

        $this->actingAs($anggota)->delete(route('logbooks.destroy', $logbook))
            ->assertRedirect(route('logbooks.index'));

        Storage::disk('public')->assertMissing($pathAkhir);
        $this->assertModelMissing($logbook);
    }
}

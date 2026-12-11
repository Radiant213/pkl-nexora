<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NoteTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_members_can_view_notes_transparently_with_pinned_first_and_filters(): void
    {
        $afriza = User::factory()->create(['name' => 'Afriza']);
        $ahmad = User::factory()->create(['name' => 'Ahmad']);

        Note::factory()->for($afriza)->create([
            'judul' => 'Catatan Biasa Terbaru',
            'isi' => 'Isi biasa',
            'kategori' => 'Umum',
            'is_pinned' => false,
            'created_at' => now()->subMinute(),
        ]);

        Note::factory()->for($ahmad)->pinned()->create([
            'judul' => 'Pengumuman Penting Disematkan',
            'isi' => 'Harap kumpulkan laporan mingguan',
            'kategori' => 'Info Pembimbing',
            'created_at' => now()->subDays(2),
        ]);

        // Transparan & urutan pinned selalu di atas meskipun lebih lama
        $response = $this->actingAs($afriza)->get(route('notes.index'))
            ->assertOk()
            ->assertSeeInOrder(['Pengumuman Penting Disematkan', 'Catatan Biasa Terbaru']);

        $response->assertSee('Ahmad');

        // Filter kategori
        $this->actingAs($afriza)->get(route('notes.index', ['kategori' => 'Info Pembimbing']))
            ->assertOk()
            ->assertSee('Pengumuman Penting Disematkan')
            ->assertDontSee('Catatan Biasa Terbaru');

        // Filter pencarian
        $this->actingAs($afriza)->get(route('notes.index', ['search' => 'laporan']))
            ->assertOk()
            ->assertSee('Pengumuman Penting Disematkan')
            ->assertDontSee('Catatan Biasa Terbaru');
    }

    public function test_member_can_create_note_with_photo_and_user_id_cannot_be_spoofed(): void
    {
        Storage::fake('public');

        $afriza = User::factory()->create(['name' => 'Afriza']);
        $lain = User::factory()->create(['name' => 'Kiara']);

        $foto = UploadedFile::fake()->image('note-foto.jpg', 800, 600);

        $this->actingAs($afriza)->post(route('notes.store'), [
            'user_id' => $lain->id,
            'judul' => 'Catatan Tugas API',
            'isi' => 'Dokumentasi endpoint baru selesai.',
            'kategori' => 'Tugas',
            'foto' => $foto,
            'is_pinned' => '1',
        ])->assertRedirect(route('notes.index'))->assertSessionHas('success');

        $note = Note::where('judul', 'Catatan Tugas API')->firstOrFail();

        $this->assertSame($afriza->id, $note->user_id);
        $this->assertTrue($note->is_pinned);
        $this->assertNotNull($note->foto);
        Storage::disk('public')->assertExists($note->foto);
    }

    public function test_only_owner_or_admin_can_update_pin_or_delete_note(): void
    {
        $pemilik = User::factory()->create(['name' => 'Mikail']);
        $pesertaLain = User::factory()->create(['name' => 'Kiara']);
        $admin = User::factory()->admin()->create(['name' => 'Galang']);

        $note = Note::factory()->for($pemilik)->create([
            'judul' => 'Catatan Awal',
            'isi' => 'Isi awal',
            'kategori' => 'Umum',
            'is_pinned' => false,
        ]);

        // Peserta lain ditolak mengedit, pin, maupun menghapus
        $this->actingAs($pesertaLain)->get(route('notes.edit', $note))->assertForbidden();
        $this->actingAs($pesertaLain)->put(route('notes.update', $note), [
            'judul' => 'Diubah ilegal',
            'isi' => 'Tidak boleh',
            'kategori' => 'Umum',
        ])->assertForbidden();
        $this->actingAs($pesertaLain)->patch(route('notes.pin', $note))->assertForbidden();
        $this->actingAs($pesertaLain)->delete(route('notes.destroy', $note))->assertForbidden();

        // Pemilik bisa pin/unpin dan update miliknya sendiri
        $this->actingAs($pemilik)->patch(route('notes.pin', $note))->assertRedirect();
        $this->assertTrue($note->fresh()->is_pinned);

        $this->actingAs($pemilik)->put(route('notes.update', $note), [
            'judul' => 'Catatan Diedit Pemilik',
            'isi' => 'Isi diperbarui pemilik',
            'kategori' => 'Penting',
            'is_pinned' => '1',
        ])->assertRedirect(route('notes.index'));
        $this->assertSame('Catatan Diedit Pemilik', $note->fresh()->judul);

        // Admin juga bisa edit, unpin, dan hapus note milik anggota lain
        $this->actingAs($admin)->patch(route('notes.pin', $note))->assertRedirect();
        $this->assertFalse($note->fresh()->is_pinned);

        $this->actingAs($admin)->put(route('notes.update', $note), [
            'judul' => 'Catatan Dirapikan Admin',
            'isi' => 'Isi diperbarui admin',
            'kategori' => 'Info Pembimbing',
        ])->assertRedirect(route('notes.index'));
        $this->assertSame($pemilik->id, $note->fresh()->user_id);

        $this->actingAs($admin)->delete(route('notes.destroy', $note))
            ->assertRedirect(route('notes.index'));
        $this->assertModelMissing($note);
    }

    public function test_replacing_removing_or_deleting_note_deletes_old_photo_from_storage(): void
    {
        Storage::fake('public');

        $anggota = User::factory()->create();
        $fotoAwal = UploadedFile::fake()->image('awal.jpg', 400, 300);

        $this->actingAs($anggota)->post(route('notes.store'), [
            'judul' => 'Note Foto',
            'isi' => 'Dengan lampiran foto',
            'kategori' => 'Umum',
            'foto' => $fotoAwal,
        ])->assertRedirect(route('notes.index'));

        $note = Note::firstOrFail();
        $pathAwal = $note->foto;
        Storage::disk('public')->assertExists($pathAwal);

        // Ganti foto dengan file baru -> foto lama terhapus
        $fotoBaru = UploadedFile::fake()->image('baru.webp', 400, 300);
        $this->actingAs($anggota)->put(route('notes.update', $note), [
            'judul' => 'Note Foto',
            'isi' => 'Foto diganti',
            'kategori' => 'Umum',
            'foto' => $fotoBaru,
        ])->assertRedirect(route('notes.index'));

        $pathBaru = $note->fresh()->foto;
        $this->assertNotSame($pathAwal, $pathBaru);
        Storage::disk('public')->assertMissing($pathAwal);
        Storage::disk('public')->assertExists($pathBaru);

        // Hapus foto via checkbox hapus_foto -> file terhapus
        $this->actingAs($anggota)->put(route('notes.update', $note), [
            'judul' => 'Note Foto',
            'isi' => 'Tanpa foto',
            'kategori' => 'Umum',
            'hapus_foto' => '1',
        ])->assertRedirect(route('notes.index'));

        $this->assertNull($note->fresh()->foto);
        Storage::disk('public')->assertMissing($pathBaru);

        // Upload foto lagi lalu hapus note -> foto ikut terhapus
        $fotoAkhir = UploadedFile::fake()->image('akhir.jpg', 400, 300);
        $this->actingAs($anggota)->put(route('notes.update', $note), [
            'judul' => 'Note Foto',
            'isi' => 'Upload ulang',
            'kategori' => 'Umum',
            'foto' => $fotoAkhir,
        ])->assertRedirect(route('notes.index'));

        $pathAkhir = $note->fresh()->foto;
        Storage::disk('public')->assertExists($pathAkhir);

        $this->actingAs($anggota)->delete(route('notes.destroy', $note))
            ->assertRedirect(route('notes.index'));

        Storage::disk('public')->assertMissing($pathAkhir);
        $this->assertModelMissing($note);
    }

    public function test_note_validates_photo_must_be_image_and_under_2048_kb(): void
    {
        Storage::fake('public');
        $anggota = User::factory()->create();

        $this->actingAs($anggota)->post(route('notes.store'), [
            'judul' => 'Note Invalid',
            'isi' => 'File bukan gambar',
            'foto' => UploadedFile::fake()->create('bukan-gambar.txt', 50, 'text/plain'),
        ])->assertSessionHasErrors('foto');

        $this->actingAs($anggota)->post(route('notes.store'), [
            'judul' => 'Note Terlalu Besar',
            'isi' => 'File terlalu besar',
            'foto' => UploadedFile::fake()->create('besar.jpg', 3000, 'image/jpeg'),
        ])->assertSessionHasErrors('foto');

        $this->assertSame(0, Note::count());
    }
}

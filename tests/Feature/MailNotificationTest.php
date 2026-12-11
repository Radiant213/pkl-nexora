<?php

namespace Tests\Feature;

use App\Mail\IzinSakitNotificationMail;
use App\Mail\NoteCreatedMail;
use App\Mail\ReminderMasukMail;
use App\Mail\ReminderPulangMail;
use App\Models\Logbook;
use App\Models\Note;
use App\Models\Presence;
use App\Models\User;
use App\StatusPresensi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MailNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_creating_note_queues_email_only_to_other_active_members_with_email(): void
    {
        Mail::fake();

        $pembuat = User::factory()->create(['name' => 'Afriza', 'email' => 'afriza@example.com']);
        $penerima1 = User::factory()->create(['name' => 'Ahmad', 'email' => 'ahmad@example.com']);
        $penerima2 = User::factory()->admin()->create(['name' => 'Galang', 'email' => 'galang@example.com']);
        $nonaktif = User::factory()->nonaktif()->create(['name' => 'Nonaktif', 'email' => 'nonaktif@example.com']);
        $tanpaEmail = User::factory()->create(['name' => 'Tanpa Email', 'email' => null]);

        $this->actingAs($pembuat)->post(route('notes.store'), [
            'judul' => 'Jadwal Presentasi PKL',
            'isi' => 'Presentasi dilakukan hari Jumat pukul 09.00 WIB di ruang rapat.',
            'kategori' => 'Penting',
        ])->assertRedirect(route('notes.index'));

        Mail::assertQueuedCount(2);

        Mail::assertQueued(NoteCreatedMail::class, fn (NoteCreatedMail $mail) => $mail->hasTo($penerima1->email));
        Mail::assertQueued(NoteCreatedMail::class, fn (NoteCreatedMail $mail) => $mail->hasTo($penerima2->email));
        Mail::assertNotQueued(NoteCreatedMail::class, fn (NoteCreatedMail $mail) => $mail->hasTo($pembuat->email));
        Mail::assertNotQueued(NoteCreatedMail::class, fn (NoteCreatedMail $mail) => $mail->hasTo($nonaktif->email));
        $this->assertNotNull($tanpaEmail);

        $note = Note::firstOrFail();
        $mailable = new NoteCreatedMail($note);
        $mailable->assertSeeInHtml('Jadwal Presentasi PKL');
        $mailable->assertSeeInHtml('Afriza');
        $mailable->assertSeeInHtml('Penting');
        $mailable->assertSeeInHtml(route('notes.index'));
    }

    public function test_recording_izin_or_sakit_queues_email_to_other_active_members_while_tanpa_keterangan_does_not(): void
    {
        Mail::fake();

        $pelapor = User::factory()->create(['name' => 'Kiara', 'email' => 'kiara@example.com']);
        $rekan1 = User::factory()->create(['name' => 'Mikail', 'email' => 'mikail@example.com']);
        $rekan2 = User::factory()->admin()->create(['name' => 'Galang', 'email' => 'galang@example.com']);
        $nonaktif = User::factory()->nonaktif()->create(['name' => 'Nonaktif', 'email' => 'off@example.com']);

        Carbon::setTestNow(Carbon::create(2026, 12, 11, 8, 0, 0, 'Asia/Jakarta'));

        // Catat Sakit -> kirim ke 2 rekan aktif lain
        $this->actingAs($pelapor)->post(route('presensi.status'), [
            'tanggal' => '2026-12-11',
            'status' => 'Sakit',
            'keterangan' => 'Demam tinggi, istirahat di rumah',
        ])->assertRedirect(route('presensi.index'));

        Mail::assertQueuedCount(2);
        Mail::assertQueued(IzinSakitNotificationMail::class, fn (IzinSakitNotificationMail $mail) => $mail->hasTo($rekan1->email));
        Mail::assertQueued(IzinSakitNotificationMail::class, fn (IzinSakitNotificationMail $mail) => $mail->hasTo($rekan2->email));
        Mail::assertNotQueued(IzinSakitNotificationMail::class, fn (IzinSakitNotificationMail $mail) => $mail->hasTo($pelapor->email));
        Mail::assertNotQueued(IzinSakitNotificationMail::class, fn (IzinSakitNotificationMail $mail) => $mail->hasTo($nonaktif->email));

        $presence = Presence::where('user_id', $pelapor->id)->firstOrFail();
        $mailable = new IzinSakitNotificationMail($presence);
        $mailable->assertSeeInHtml('Kiara');
        $mailable->assertSeeInHtml('Sakit');
        $mailable->assertSeeInHtml('Demam tinggi, istirahat di rumah');

        // Catat Tanpa Keterangan tidak memicu email Izin/Sakit
        Mail::fake();

        $this->actingAs($rekan1)->post(route('presensi.status'), [
            'tanggal' => '2026-12-11',
            'status' => 'Tanpa Keterangan',
            'keterangan' => null,
        ])->assertRedirect(route('presensi.index'));

        Mail::assertNothingQueued();
    }

    public function test_ingatkan_masuk_command_sends_only_to_active_members_without_presence_on_workdays(): void
    {
        Mail::fake();
        Carbon::setTestNow(Carbon::create(2026, 12, 11, 7, 5, 0, 'Asia/Jakarta')); // Jumat (hari kerja)

        $belumPresensi = User::factory()->create(['name' => 'Afriza', 'email' => 'afriza@example.com']);
        $sudahCheckIn = User::factory()->create(['name' => 'Ahmad', 'email' => 'ahmad@example.com']);
        $sudahIzin = User::factory()->create(['name' => 'Kiara', 'email' => 'kiara@example.com']);
        $nonaktif = User::factory()->nonaktif()->create(['name' => 'Nonaktif', 'email' => 'off@example.com']);
        User::factory()->create(['name' => 'Tanpa Email', 'email' => null]);

        Presence::factory()->for($sudahCheckIn)->create([
            'tanggal' => '2026-12-11',
            'jam_masuk' => '07:02:00',
            'status' => StatusPresensi::Hadir,
        ]);

        Presence::factory()->for($sudahIzin)->status(StatusPresensi::Izin)->create([
            'tanggal' => '2026-12-11',
            'keterangan' => 'Acara keluarga',
        ]);

        $this->artisan('pkl:ingatkan-masuk')->assertSuccessful();

        Mail::assertQueuedCount(1);
        Mail::assertQueued(ReminderMasukMail::class, fn (ReminderMasukMail $mail) => $mail->hasTo($belumPresensi->email));
        Mail::assertNotQueued(ReminderMasukMail::class, fn (ReminderMasukMail $mail) => $mail->hasTo($sudahCheckIn->email));
        Mail::assertNotQueued(ReminderMasukMail::class, fn (ReminderMasukMail $mail) => $mail->hasTo($sudahIzin->email));
        Mail::assertNotQueued(ReminderMasukMail::class, fn (ReminderMasukMail $mail) => $mail->hasTo($nonaktif->email));

        // Hari libur (Minggu) tidak mengirim reminder
        Mail::fake();
        Carbon::setTestNow(Carbon::create(2026, 12, 13, 7, 5, 0, 'Asia/Jakarta'));

        $this->artisan('pkl:ingatkan-masuk')->assertSuccessful();
        Mail::assertNothingQueued();
    }

    public function test_ingatkan_pulang_command_sends_only_to_checked_in_members_missing_checkout_or_logbook(): void
    {
        Mail::fake();
        Carbon::setTestNow(Carbon::create(2026, 12, 11, 15, 30, 0, 'Asia/Jakarta')); // Jumat

        $lengkap = User::factory()->create(['name' => 'Afriza', 'email' => 'afriza@example.com']);
        $belumCheckout = User::factory()->create(['name' => 'Ahmad', 'email' => 'ahmad@example.com']);
        $belumLogbook = User::factory()->create(['name' => 'Mikail', 'email' => 'mikail@example.com']);
        $belumKeduanya = User::factory()->admin()->create(['name' => 'Galang', 'email' => 'galang@example.com']);
        $sedangIzin = User::factory()->create(['name' => 'Kiara', 'email' => 'kiara@example.com']);
        $belumMasuk = User::factory()->create(['name' => 'Belum Masuk', 'email' => 'belum@example.com']);

        // 1. Lengkap (check-in + check-out + logbook) -> TIDAK dikirimi
        Presence::factory()->for($lengkap)->create([
            'tanggal' => '2026-12-11',
            'jam_masuk' => '07:10:00',
            'jam_pulang' => '14:05:00',
        ]);
        Logbook::factory()->for($lengkap)->create(['tanggal' => '2026-12-11']);

        // 2. Sudah check-in + logbook, belum check-out -> DIKIRIMI
        Presence::factory()->for($belumCheckout)->create([
            'tanggal' => '2026-12-11',
            'jam_masuk' => '07:12:00',
            'jam_pulang' => null,
        ]);
        Logbook::factory()->for($belumCheckout)->create(['tanggal' => '2026-12-11']);

        // 3. Sudah check-in + check-out, belum isi logbook -> DIKIRIMI
        Presence::factory()->for($belumLogbook)->create([
            'tanggal' => '2026-12-11',
            'jam_masuk' => '07:14:00',
            'jam_pulang' => '14:10:00',
        ]);

        // 4. Sudah check-in, belum check-out & belum isi logbook -> DIKIRIMI
        Presence::factory()->for($belumKeduanya)->create([
            'tanggal' => '2026-12-11',
            'jam_masuk' => '07:15:00',
            'jam_pulang' => null,
        ]);

        // 5. Sedang Izin (jam_masuk null) -> TIDAK dikirimi
        Presence::factory()->for($sedangIzin)->status(StatusPresensi::Izin)->create([
            'tanggal' => '2026-12-11',
            'keterangan' => 'Keperluan mendadak',
        ]);

        $this->artisan('pkl:ingatkan-pulang')->assertSuccessful();

        Mail::assertQueuedCount(3);
        Mail::assertQueued(ReminderPulangMail::class, fn (ReminderPulangMail $mail) => $mail->hasTo($belumCheckout->email)
            && $mail->belumCheckOut === true
            && $mail->belumIsiLogbook === false);
        Mail::assertQueued(ReminderPulangMail::class, fn (ReminderPulangMail $mail) => $mail->hasTo($belumLogbook->email)
            && $mail->belumCheckOut === false
            && $mail->belumIsiLogbook === true);
        Mail::assertQueued(ReminderPulangMail::class, fn (ReminderPulangMail $mail) => $mail->hasTo($belumKeduanya->email)
            && $mail->belumCheckOut === true
            && $mail->belumIsiLogbook === true);

        Mail::assertNotQueued(ReminderPulangMail::class, fn (ReminderPulangMail $mail) => $mail->hasTo($lengkap->email));
        Mail::assertNotQueued(ReminderPulangMail::class, fn (ReminderPulangMail $mail) => $mail->hasTo($sedangIzin->email));
        Mail::assertNotQueued(ReminderPulangMail::class, fn (ReminderPulangMail $mail) => $mail->hasTo($belumMasuk->email));

        // Hari libur (Minggu) tidak mengirim reminder
        Mail::fake();
        Carbon::setTestNow(Carbon::create(2026, 12, 13, 15, 30, 0, 'Asia/Jakarta'));

        $this->artisan('pkl:ingatkan-pulang')->assertSuccessful();
        Mail::assertNothingQueued();
    }

    public function test_mailables_render_and_send_cleanly_using_log_mailer(): void
    {
        config(['mail.default' => 'log']);

        $user = User::factory()->create(['name' => 'Afriza', 'email' => 'afriza@example.com']);
        $note = Note::factory()->for($user)->create(['judul' => 'Catatan Uji Log']);
        $presence = Presence::factory()->for($user)->status(StatusPresensi::Izin)->create([
            'tanggal' => '2026-12-11',
            'keterangan' => 'Uji log mailer',
        ]);

        Mail::to($user->email)->send(new NoteCreatedMail($note));
        Mail::to($user->email)->send(new IzinSakitNotificationMail($presence));
        Mail::to($user->email)->send(new ReminderMasukMail($user, 'Jumat, 11 Desember 2026', '07:15'));
        Mail::to($user->email)->send(new ReminderPulangMail($user, 'Jumat, 11 Desember 2026', true, true));

        $this->assertTrue(true);
    }
}

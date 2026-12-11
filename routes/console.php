<?php

use App\Mail\ReminderMasukMail;
use App\Mail\ReminderPulangMail;
use App\Models\Presence;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('presensi:tandai-tanpa-keterangan {--tanggal= : Tanggal (Y-m-d), default hari ini}', function () {
    $tanggal = $this->option('tanggal') ? Carbon::parse($this->option('tanggal')) : today();

    $jumlah = Presence::tandaiTanpaKeterangan($tanggal);

    $this->info("{$jumlah} peserta ditandai Tanpa Keterangan pada {$tanggal->toDateString()}.");
})->purpose('Menandai peserta yang tidak presensi pada hari kerja sebagai Tanpa Keterangan');

Artisan::command('pkl:ingatkan-masuk', function () {
    $tanggal = today();

    if (! Setting::isHariKerja($tanggal)) {
        $this->info('Hari ini bukan hari kerja. Reminder masuk dilewati.');

        return 0;
    }

    $tanggalLabel = $tanggal->translatedFormat('l, d F Y');
    $jamMasuk = Setting::jamMasuk();

    $penerima = User::query()
        ->aktif()
        ->whereNotNull('email')
        ->where('email', '!=', '')
        ->whereDoesntHave('presences', fn ($q) => $q->whereDate('tanggal', $tanggal->toDateString()))
        ->get();

    foreach ($penerima as $user) {
        Mail::to($user->email)->queue(new ReminderMasukMail($user, $tanggalLabel, $jamMasuk));
    }

    $this->info("Reminder masuk dijadwalkan untuk {$penerima->count()} anggota.");

    return 0;
})->purpose('Mengirim pengingat presensi masuk ke anggota aktif yang belum presensi hari ini');

Artisan::command('pkl:ingatkan-pulang', function () {
    $tanggal = today();

    if (! Setting::isHariKerja($tanggal)) {
        $this->info('Hari ini bukan hari kerja. Reminder pulang dilewati.');

        return 0;
    }

    $tanggalString = $tanggal->toDateString();
    $tanggalLabel = $tanggal->translatedFormat('l, d F Y');

    $kandidat = User::query()
        ->aktif()
        ->whereNotNull('email')
        ->where('email', '!=', '')
        ->whereHas('presences', fn ($q) => $q
            ->whereDate('tanggal', $tanggalString)
            ->whereNotNull('jam_masuk'))
        ->where(function ($q) use ($tanggalString) {
            $q->whereHas('presences', fn ($p) => $p
                ->whereDate('tanggal', $tanggalString)
                ->whereNotNull('jam_masuk')
                ->whereNull('jam_pulang'))
                ->orWhereDoesntHave('logbooks', fn ($l) => $l
                    ->whereDate('tanggal', $tanggalString));
        })
        ->with([
            'presences' => fn ($q) => $q->whereDate('tanggal', $tanggalString),
            'logbooks' => fn ($q) => $q->whereDate('tanggal', $tanggalString),
        ])
        ->get();

    foreach ($kandidat as $user) {
        $presensi = $user->presences->first();
        $belumCheckOut = $presensi !== null && $presensi->jam_pulang === null;
        $belumIsiLogbook = $user->logbooks->isEmpty();

        Mail::to($user->email)->queue(new ReminderPulangMail($user, $tanggalLabel, $belumCheckOut, $belumIsiLogbook));
    }

    $this->info("Reminder pulang/logbook dijadwalkan untuk {$kandidat->count()} anggota.");

    return 0;
})->purpose('Mengirim pengingat check-out dan pengisian logbook ke anggota yang belum lengkap');

Schedule::command('pkl:ingatkan-masuk')
    ->dailyAt('07:05')
    ->when(fn () => Setting::isHariKerja(today()))
    ->withoutOverlapping();

Schedule::command('pkl:ingatkan-pulang')
    ->dailyAt('15:30')
    ->when(fn () => Setting::isHariKerja(today()))
    ->withoutOverlapping();

Schedule::command('presensi:tandai-tanpa-keterangan')
    ->dailyAt('23:55')
    ->when(fn () => Setting::isHariKerja(today()))
    ->withoutOverlapping();

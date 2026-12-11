<?php

namespace App\Http\Controllers;

use App\Mail\IzinSakitNotificationMail;
use App\Models\Bidang;
use App\Models\Presence;
use App\Models\Setting;
use App\Models\User;
use App\StatusPresensi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PresenceController extends Controller
{
    /**
     * Halaman presensi bersama: aksi check-in/out pribadi, form status izin/sakit,
     * dan tabel riwayat presensi seluruh anggota dengan filter lengkap.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $daftarPeriode = config('pkl.periode');

        $filter = $request->validate([
            'tanggal' => ['nullable', 'date'],
            'periode' => ['nullable', Rule::in(array_keys($daftarPeriode))],
            'user_id' => ['nullable', 'integer'],
        ]);

        $presences = Presence::with(['user.bidang'])
            ->when(! empty($filter['tanggal']), fn (Builder $q) => $q->whereDate('tanggal', $filter['tanggal']))
            ->when(! empty($filter['periode']), function (Builder $q) use ($filter) {
                [$tahun, $bulan] = explode('-', $filter['periode']);
                $q->whereYear('tanggal', (int) $tahun)->whereMonth('tanggal', (int) $bulan);
            })
            ->when(! empty($filter['user_id']), fn (Builder $q) => $q->where('user_id', $filter['user_id']))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('presensi.index', [
            'presensiHariIni' => $user->presensiHariIni()->first(),
            'presences' => $presences,
            'filter' => $filter,
            'daftarAnggota' => User::aktif()->orderBy('name')->get(['id', 'name']),
            'bidang' => Bidang::default(),
            'daftarPeriode' => $daftarPeriode,
            'jamMasuk' => Setting::jamMasuk(),
            'jamPulang' => Setting::jamPulang(),
            'toleransi' => Setting::toleransiTerlambat(),
        ]);
    }

    public function checkIn(Request $request): RedirectResponse
    {
        $user = $request->user();
        $waktu = now();

        if ($user->presensiHariIni()->exists()) {
            return back()->with('error', 'Anda sudah memiliki data presensi hari ini.');
        }

        $data = $request->validate([
            'foto_masuk' => ['nullable', 'image', 'max:2048'],
        ]);

        $terlambat = Setting::isTerlambat($waktu);
        $menitTerlambat = $terlambat
            ? max(1, (int) Carbon::parse($waktu->toDateString().' '.Setting::jamMasuk(), $waktu->getTimezone())->diffInMinutes($waktu))
            : 0;

        $fotoMasukPath = $request->hasFile('foto_masuk')
            ? $request->file('foto_masuk')->store('presensi', 'public')
            : null;

        try {
            $user->presences()->create([
                'tanggal' => $waktu->toDateString(),
                'jam_masuk' => $waktu->format('H:i:s'),
                'foto_masuk' => $fotoMasukPath,
                'status' => $terlambat ? StatusPresensi::Terlambat : StatusPresensi::Hadir,
                'keterangan' => $terlambat ? "Terlambat {$menitTerlambat} menit" : null,
            ]);
        } catch (UniqueConstraintViolationException) {
            if ($fotoMasukPath !== null) {
                Storage::disk('public')->delete($fotoMasukPath);
            }

            return back()->with('error', 'Anda sudah memiliki data presensi hari ini.');
        }

        return back()->with('success', 'Check-in berhasil pada pukul '.$waktu->format('H:i').' WIB.'.($terlambat ? " Status tercatat Terlambat ({$menitTerlambat} menit)." : ''));
    }

    public function checkOut(Request $request): RedirectResponse
    {
        $presensi = $request->user()->presensiHariIni()->first();

        if ($presensi === null || $presensi->jam_masuk === null) {
            return back()->with('error', 'Anda belum melakukan check-in hari ini.');
        }

        if ($presensi->sudahCheckOut()) {
            return back()->with('error', 'Anda sudah melakukan check-out hari ini.');
        }

        $waktu = now();

        if (! Setting::bisaCheckOut($waktu)) {
            return back()->with('error', 'Check-out belum dapat dilakukan sebelum pukul '.Setting::jamPulang().' WIB.');
        }

        $request->validate([
            'foto_pulang' => ['nullable', 'image', 'max:2048'],
        ]);

        $atribut = [
            'jam_pulang' => $waktu->format('H:i:s'),
        ];

        if ($request->hasFile('foto_pulang')) {
            $atribut['foto_pulang'] = $request->file('foto_pulang')->store('presensi', 'public');
        }

        $presensi->update($atribut);

        return back()->with('success', 'Check-out berhasil pada pukul '.$waktu->format('H:i').' WIB. Presensi hari ini selesai.');
    }

    /**
     * Mencatat status ketidakhadiran pribadi (Izin / Sakit / Tanpa Keterangan) tanpa duplikasi tanggal.
     */
    public function storeStatus(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'tanggal' => ['required', 'date', 'before_or_equal:'.today()->addDays(14)->toDateString()],
            'status' => ['required', Rule::in([
                StatusPresensi::Izin->value,
                StatusPresensi::Sakit->value,
                StatusPresensi::TanpaKeterangan->value,
            ])],
            'keterangan' => ['required_if:status,Izin,Sakit', 'nullable', 'string', 'max:500'],
        ]);

        if ($user->presences()->whereDate('tanggal', $data['tanggal'])->exists()) {
            return back()->withInput()->withErrors([
                'tanggal' => 'Data presensi Anda pada tanggal tersebut sudah ada. Gunakan tombol Edit jika ingin mengubahnya.',
            ]);
        }

        try {
            $presensi = $user->presences()->create([
                'tanggal' => $data['tanggal'],
                'status' => $data['status'],
                'keterangan' => $data['keterangan'] ?? null,
            ]);
        } catch (UniqueConstraintViolationException) {
            return back()->withInput()->withErrors(['tanggal' => 'Data presensi pada tanggal tersebut sudah tercatat.']);
        }

        if (in_array($presensi->status, [StatusPresensi::Izin, StatusPresensi::Sakit], true)) {
            $penerima = User::query()->penerimaNotifikasiLain($user)->get();
            foreach ($penerima as $anggota) {
                Mail::to($anggota->email)->queue(new IzinSakitNotificationMail($presensi));
            }
        }

        return redirect()->route('presensi.index')
            ->with('success', 'Status presensi ('.$data['status'].') berhasil dicatat.');
    }

    public function edit(Presence $presence): View
    {
        Gate::authorize('update', $presence);

        return view('presensi.edit', [
            'presence' => $presence->load('user.bidang'),
            'daftarStatus' => StatusPresensi::cases(),
        ]);
    }

    public function update(Request $request, Presence $presence): RedirectResponse
    {
        Gate::authorize('update', $presence);

        $rules = [
            'status' => ['required', Rule::enum(StatusPresensi::class)],
            'keterangan' => ['required_if:status,Izin,Sakit', 'nullable', 'string', 'max:500'],
        ];

        if ($request->user()->isAdmin()) {
            $rules['jam_masuk'] = ['nullable', 'date_format:H:i', 'required_with:jam_pulang'];
            $rules['jam_pulang'] = ['nullable', 'date_format:H:i', 'after:jam_masuk'];
        }

        $data = $request->validate($rules);

        $statusBaru = StatusPresensi::from($data['status']);

        // Jika diubah ke Izin/Sakit/Tanpa Keterangan, jam masuk/pulang dikosongkan agar data konsisten.
        $atribut = [
            'status' => $statusBaru,
            'keterangan' => $data['keterangan'] ?? null,
        ];

        if (! in_array($statusBaru, StatusPresensi::hadir(), true)) {
            $presence->hapusFoto();
            $atribut['jam_masuk'] = null;
            $atribut['jam_pulang'] = null;
            $atribut['foto_masuk'] = null;
            $atribut['foto_pulang'] = null;
        } elseif ($request->user()->isAdmin()) {
            if ($request->exists('jam_masuk')) {
                $atribut['jam_masuk'] = ! empty($data['jam_masuk']) ? $data['jam_masuk'].':00' : null;
            }
            if ($request->exists('jam_pulang')) {
                $atribut['jam_pulang'] = ! empty($data['jam_pulang']) ? $data['jam_pulang'].':00' : null;
            }
        }

        $presence->update($atribut);

        return redirect()->route('presensi.index')
            ->with('success', 'Data presensi berhasil diperbarui.');
    }

    public function destroy(Presence $presence): RedirectResponse
    {
        Gate::authorize('delete', $presence);

        $presence->delete();

        return redirect()->route('presensi.index')
            ->with('success', 'Data presensi berhasil dihapus.');
    }

    /**
     * Pengaturan jam masuk & toleransi keterlambatan (khusus admin).
     */
    public function updatePengaturan(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $data = $request->validate([
            'jam_masuk' => ['required', 'date_format:H:i'],
            'jam_pulang' => ['required', 'date_format:H:i', 'after:jam_masuk'],
            'toleransi_terlambat' => ['required', 'integer', 'between:0,180'],
        ]);

        Setting::simpan($data);

        return back()->with('success', 'Pengaturan jam kerja berhasil disimpan.');
    }
}

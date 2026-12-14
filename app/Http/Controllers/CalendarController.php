<?php

namespace App\Http\Controllers;

use App\Models\Logbook;
use App\Models\Note;
use App\Models\Presence;
use App\Models\Setting;
use App\Models\User;
use App\StatusPresensi;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filter = $request->validate([
            'bulan' => ['nullable', 'date_format:Y-m'],
            'user_id' => ['nullable', 'integer'],
        ]);

        $bulanInput = $filter['bulan'] ?? now()->format('Y-m');
        $selectedUserId = ! empty($filter['user_id']) ? (int) $filter['user_id'] : null;

        $bulanAktif = Carbon::createFromFormat('Y-m', $bulanInput)->startOfMonth();
        $gridStart = $bulanAktif->copy()->startOfWeek(CarbonInterface::MONDAY);
        $gridEnd = $bulanAktif->copy()->endOfMonth()->endOfWeek(CarbonInterface::SUNDAY);

        $daftarAnggota = User::aktif()->orderBy('name')->get(['id', 'name', 'avatar']);
        $anggotaTampil = $selectedUserId !== null
            ? $daftarAnggota->where('id', $selectedUserId)->values()
            : $daftarAnggota;

        $presencesByDate = Presence::with('user')
            ->whereBetween('tanggal', [$gridStart->toDateString(), $gridEnd->toDateString()])
            ->when($selectedUserId !== null, fn (Builder $q) => $q->where('user_id', $selectedUserId))
            ->get()
            ->groupBy(fn (Presence $p) => $p->tanggal->toDateString());

        $logbooksByDate = Logbook::with('user')
            ->whereBetween('tanggal', [$gridStart->toDateString(), $gridEnd->toDateString()])
            ->when($selectedUserId !== null, fn (Builder $q) => $q->where('user_id', $selectedUserId))
            ->orderByDesc('id')
            ->get()
            ->groupBy(fn (Logbook $l) => $l->tanggal->toDateString());

        $timezone = config('app.timezone', 'Asia/Jakarta');

        $notesByDate = Note::with('user')
            ->visibleTo($request->user())
            ->whereBetween('created_at', [$gridStart->copy()->startOfDay(), $gridEnd->copy()->endOfDay()])
            ->when($selectedUserId !== null, fn (Builder $q) => $q->where('user_id', $selectedUserId))
            ->orderByDesc('is_pinned')
            ->orderByDesc('id')
            ->get()
            ->groupBy(fn (Note $n) => $n->created_at->copy()->timezone($timezone)->toDateString());

        $days = [];
        $dayDetails = [];

        foreach (CarbonPeriod::create($gridStart, $gridEnd) as $date) {
            $dateKey = $date->toDateString();
            $dayPresences = $presencesByDate->get($dateKey, collect());
            $dayLogbooks = $logbooksByDate->get($dateKey, collect());
            $dayNotes = $notesByDate->get($dateKey, collect());

            $presenceByUserId = $dayPresences->keyBy('user_id');

            $hadirCount = $dayPresences->whereIn('status', [StatusPresensi::Hadir, StatusPresensi::Terlambat])->count();
            $terlambatCount = $dayPresences->where('status', StatusPresensi::Terlambat)->count();
            $izinSakitCount = $dayPresences->whereIn('status', [StatusPresensi::Izin, StatusPresensi::Sakit])->count();
            $alphaCount = $dayPresences->where('status', StatusPresensi::TanpaKeterangan)->count();

            $days[] = [
                'date' => $dateKey,
                'dayNumber' => (int) $date->format('j'),
                'label' => $date->translatedFormat('l, d F Y'),
                'isCurrentMonth' => $date->month === $bulanAktif->month,
                'isToday' => $date->isToday(),
                'isHariKerja' => Setting::isHariKerja($date),
                'hadirCount' => $hadirCount,
                'terlambatCount' => $terlambatCount,
                'izinSakitCount' => $izinSakitCount,
                'alphaCount' => $alphaCount,
                'logbookCount' => $dayLogbooks->count(),
                'noteCount' => $dayNotes->count(),
            ];

            $dayDetails[$dateKey] = [
                'date' => $dateKey,
                'label' => $date->translatedFormat('l, d F Y'),
                'isToday' => $date->isToday(),
                'isHariKerja' => Setting::isHariKerja($date),
                'presences' => $anggotaTampil->map(function (User $member) use ($presenceByUserId): array {
                    /** @var Presence|null $p */
                    $p = $presenceByUserId->get($member->id);

                    return [
                        'name' => $member->name,
                        'inisial' => $member->inisial(),
                        'avatar' => $member->avatar,
                        'status' => $p ? $p->status->value : 'Belum Presensi',
                        'badgeClass' => $p ? $p->status->badgeClass() : 'badge-soft-secondary',
                        'jamMasuk' => $p?->jamMasukSingkat(),
                        'jamPulang' => $p?->jamPulangSingkat(),
                        'keterangan' => $p?->keterangan,
                        'fotoMasukUrl' => $p?->fotoMasukUrl(),
                        'fotoPulangUrl' => $p?->fotoPulangUrl(),
                    ];
                })->values()->all(),
                'logbooks' => $dayLogbooks->map(fn (Logbook $l): array => [
                    'judul' => $l->judul_kegiatan,
                    'deskripsi' => $l->deskripsi_kegiatan,
                    'status' => $l->status,
                    'badgeClass' => $l->status === 'Selesai' ? 'badge-selesai' : 'badge-proses',
                    'userName' => $l->user?->name ?? 'Data lama',
                    'fotoUrl' => $l->fotoUrl(),
                ])->values()->all(),
                'notes' => $dayNotes->map(fn (Note $n): array => [
                    'judul' => $n->judul,
                    'isi' => $n->isi,
                    'kategori' => $n->kategori,
                    'kategoriBadgeClass' => Note::kategoriBadgeClass($n->kategori),
                    'visibility' => $n->visibility,
                    'isPrivate' => $n->isPrivate(),
                    'isPinned' => $n->is_pinned,
                    'userName' => $n->user?->name ?? 'Anggota PKL',
                    'waktu' => $n->created_at->copy()->timezone($timezone)->format('H:i').' WIB',
                    'fotoUrl' => $n->fotoUrl(),
                ])->values()->all(),
            ];
        }

        return view('kalender.index', [
            'bulanAktif' => $bulanAktif,
            'prevBulan' => $bulanAktif->copy()->subMonth()->format('Y-m'),
            'nextBulan' => $bulanAktif->copy()->addMonth()->format('Y-m'),
            'hariIniBulan' => now()->format('Y-m'),
            'selectedUserId' => $selectedUserId,
            'daftarAnggota' => $daftarAnggota,
            'days' => $days,
            'dayDetails' => $dayDetails,
        ]);
    }
}

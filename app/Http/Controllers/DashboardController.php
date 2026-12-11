<?php

namespace App\Http\Controllers;

use App\Models\Logbook;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user()->load('bidang');

        $anggota = User::query()
            ->aktif()
            ->with(['bidang', 'presensiHariIni'])
            ->orderBy('name')
            ->get();

        $sudahPresensi = $anggota->filter(fn (User $item) => $item->presensiHariIni !== null)->count();

        $logbookBulanIni = Logbook::query()
            ->whereMonth('tanggal', now()->month)
            ->whereYear('tanggal', now()->year)
            ->count();

        $logbookTerbaru = Logbook::with(['user', 'bidang'])
            ->latest('tanggal')
            ->latest('id')
            ->limit(6)
            ->get();

        return view('dashboard.index', [
            'user' => $user,
            'bidang' => $user->bidangPenempatan(),
            'presensiHariIni' => $user->presensiHariIni()->first(),
            'jamMasuk' => Setting::jamMasuk(),
            'jamPulang' => Setting::jamPulang(),
            'stats' => [
                'total_anggota' => $anggota->count(),
                'sudah_presensi' => $sudahPresensi,
                'belum_presensi' => $anggota->count() - $sudahPresensi,
                'logbook_bulan_ini' => $logbookBulanIni,
            ],
            'anggotaHariIni' => $anggota,
            'logbookTerbaru' => $logbookTerbaru,
        ]);
    }
}

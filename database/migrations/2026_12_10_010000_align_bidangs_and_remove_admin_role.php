<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menyelaraskan 4 nama bidang penempatan resmi Diskominfo Banyumas secara in-place
 * (menjaga seluruh foreign key logbook & user tetap utuh) serta menonaktifkan/membersihkan
 * akun admin lama agar sistem murni digunakan 5 anggota PKL dengan hak akses setara.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $pemetaan = [
            'Bidang Aplikasi Informatika dan E-Government' => 'Bidang Aplikasi Informatika',
            'Bidang Aplikasi Informatika & E-Government' => 'Bidang Aplikasi Informatika',
            'Bidang Informasi & Komunikasi Publik (IKP)' => 'Bidang Informasi dan Komunikasi Publik',
            'Bidang Statistik & Persandian' => 'Bidang Statistik, Persandian, dan Infrastruktur Teknologi Informasi dan Komunikasi',
        ];

        foreach ($pemetaan as $lama => $baru) {
            DB::table('bidangs')->where('nama_bidang', $lama)->update([
                'nama_bidang' => $baru,
                'updated_at' => $now,
            ]);
        }

        $daftarBidang = [
            'Bidang Aplikasi Informatika',
            'Bidang Informasi dan Komunikasi Publik',
            'Bidang Statistik, Persandian, dan Infrastruktur Teknologi Informasi dan Komunikasi',
            'Sekretariat',
        ];

        foreach ($daftarBidang as $nama) {
            if (! DB::table('bidangs')->where('nama_bidang', $nama)->exists()) {
                DB::table('bidangs')->insert([
                    'nama_bidang' => $nama,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Hapus akun admin bawaan seeder lama hanya jika tidak memiliki logbook maupun presensi.
        $adminIds = DB::table('users')->where('username', 'admin')->pluck('id');

        foreach ($adminIds as $id) {
            $punyaData = DB::table('logbooks')->where('user_id', $id)->exists()
                || DB::table('presences')->where('user_id', $id)->exists();

            if ($punyaData) {
                DB::table('users')->where('id', $id)->update(['is_active' => false, 'updated_at' => $now]);
            } else {
                DB::table('users')->where('id', $id)->delete();
            }
        }

        // Pastikan seluruh akun aktif yang belum punya bidang mendapat bidang default.
        $defaultBidangId = DB::table('bidangs')
            ->where('nama_bidang', 'Bidang Aplikasi Informatika')
            ->value('id');

        if ($defaultBidangId) {
            DB::table('users')->whereNull('bidang_id')->update([
                'bidang_id' => $defaultBidangId,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        // Forward-only data migration untuk menjaga keutuhan data yang sudah ada.
    }
};

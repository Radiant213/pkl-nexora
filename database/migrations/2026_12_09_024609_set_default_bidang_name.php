<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menjadikan "Bidang Aplikasi Informatika dan E-Government" sebagai bidang default.
 * Bidang lain tidak dihapus agar logbook lama yang merujuknya tetap utuh.
 */
return new class extends Migration
{
    private const NAMA_LAMA = 'Bidang Aplikasi Informatika & E-Government';

    private const NAMA_BARU = 'Bidang Aplikasi Informatika dan E-Government';

    public function up(): void
    {
        $updated = DB::table('bidangs')->where('nama_bidang', self::NAMA_LAMA)->update([
            'nama_bidang' => self::NAMA_BARU,
            'updated_at' => now(),
        ]);

        if ($updated === 0 && ! DB::table('bidangs')->where('nama_bidang', self::NAMA_BARU)->exists()) {
            DB::table('bidangs')->insert([
                'nama_bidang' => self::NAMA_BARU,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('bidangs')->where('nama_bidang', self::NAMA_BARU)->update(['nama_bidang' => self::NAMA_LAMA]);
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $defaultNama = (string) config('pkl.default_bidang', 'Bidang Aplikasi Informatika');
        $now = now();

        $bidangId = DB::table('bidangs')->where('nama_bidang', $defaultNama)->value('id');

        if (! $bidangId) {
            $bidangId = DB::table('bidangs')->insertGetId([
                'nama_bidang' => $defaultNama,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('users')
            ->where('is_active', true)
            ->update([
                'bidang_id' => $bidangId,
                'updated_at' => $now,
            ]);
    }

    public function down(): void
    {
        // Forward-only data sync.
    }
};

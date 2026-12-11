<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $defaults = [
            'jam_masuk' => '07:15',
            'jam_pulang' => '14:00',
            'toleransi_terlambat' => '0',
        ];

        foreach ($defaults as $key => $value) {
            DB::table('settings')->updateOrInsert(
                ['key' => $key],
                ['value' => $value, 'created_at' => $now, 'updated_at' => $now],
            );
        }
    }

    public function down(): void
    {
        $now = now();

        $previous = [
            'jam_masuk' => '07:30',
            'jam_pulang' => '16:00',
            'toleransi_terlambat' => '0',
        ];

        foreach ($previous as $key => $value) {
            DB::table('settings')->updateOrInsert(
                ['key' => $key],
                ['value' => $value, 'created_at' => $now, 'updated_at' => $now],
            );
        }
    }
};

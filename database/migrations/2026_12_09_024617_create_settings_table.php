<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // Nilai awal jam kerja; dapat diubah admin melalui menu Pengaturan.
        $now = now();
        DB::table('settings')->insert([
            ['key' => 'jam_masuk', 'value' => '07:30', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'jam_pulang', 'value' => '16:00', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'toleransi_terlambat', 'value' => '0', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'hari_kerja', 'value' => '1,2,3,4,5', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};

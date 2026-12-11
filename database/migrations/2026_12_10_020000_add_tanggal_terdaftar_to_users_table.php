<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->date('tanggal_terdaftar')->nullable()->after('nomor_induk');
        });

        // Isi nilai awal dari created_at agar data anggota yang sudah ada tetap tampil sesuai sebelumnya.
        DB::table('users')->whereNull('tanggal_terdaftar')->update([
            'tanggal_terdaftar' => DB::raw('DATE(created_at)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('tanggal_terdaftar');
        });
    }
};

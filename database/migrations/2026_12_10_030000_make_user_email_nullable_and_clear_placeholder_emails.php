<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mengizinkan kolom email bernilai NULL bagi anggota yang belum mendaftarkan alamat email asli,
 * sambil tetap mempertahankan unique constraint untuk setiap email yang terisi.
 *
 * Email fiktif (*@pkl.diskominfo.local) dikosongkan; email asli (mis. afrizanuraini65@gmail.com) tetap utuh.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
        });

        DB::table('users')
            ->where('email', 'like', '%@pkl.diskominfo.local')
            ->update([
                'email' => null,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Forward-only agar tidak perlu menciptakan email fiktif saat rollback.
    }
};

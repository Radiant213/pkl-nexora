<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan kolom visibilitas (`shared` / `private`) dan penanda waktu notifikasi email.
     */
    public function up(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->string('visibility', 20)->default('shared')->after('kategori')->index();
            $table->timestamp('notified_at')->nullable()->after('is_pinned');
        });

        // Catatan lama sebelum fitur ini sudah dianggap pernah mengirim notifikasi tim.
        DB::table('notes')
            ->where('visibility', 'shared')
            ->whereNull('notified_at')
            ->update(['notified_at' => now()]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->dropIndex(['visibility']);
            $table->dropColumn(['visibility', 'notified_at']);
        });
    }
};

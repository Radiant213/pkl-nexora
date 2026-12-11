<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->unique()->after('name');
            $table->string('role')->default('peserta')->after('password');
            $table->boolean('is_active')->default(true)->after('role');
            $table->foreignId('bidang_id')->nullable()->after('is_active')->constrained('bidangs')->nullOnDelete();
            $table->string('asal_instansi')->nullable()->after('bidang_id');
            $table->string('nomor_induk')->nullable()->after('asal_instansi');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('bidang_id');
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'role', 'is_active', 'asal_instansi', 'nomor_induk']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumns('users', ['recovery_code_hash', 'recovery_code_expires_at'])) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn(['recovery_code_hash', 'recovery_code_expires_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('recovery_code_hash')->nullable()->after('tanggal_terdaftar');
            $table->timestamp('recovery_code_expires_at')->nullable()->after('recovery_code_hash');
        });
    }
};

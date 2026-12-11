<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logbooks', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->foreignId('bidang_id')->constrained('bidangs')->onDelete('cascade');
            $table->string('judul_kegiatan');
            $table->text('deskripsi_kegiatan');
            $table->enum('status', ['Proses', 'Selesai'])->default('Selesai');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logbooks');
    }
};

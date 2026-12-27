<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('riwayat_jadwal_seleksi', function (Blueprint $table) {
            $table->id();

            $table->foreignId('jadwal_seleksi_id')
                ->constrained('jadwal_seleksi')
                ->cascadeOnDelete();

            // JENIS: CREATED, RESCHEDULED
            $table->string('jenis_perubahan', 30);

            // Jadwal sebelumnya
            $table->date('tanggal_seleksi_lama')->nullable();
            $table->time('jam_test_lama')->nullable();
            $table->time('jam_wawancara_lama')->nullable();

            // Jadwal baru
            $table->date('tanggal_seleksi_baru');
            $table->time('jam_test_baru');
            $table->time('jam_wawancara_baru');

            $table->text('alasan_perubahan')->nullable();
            $table->text('catatan_konfirmasi')->nullable();

            // Admin yang menyetujui dan membuat perubahan
            $table->unsignedBigInteger('disetujui_oleh')->nullable();
            $table->timestamp('disetujui_pada')->nullable();
            $table->unsignedBigInteger('dibuat_oleh')->nullable();

            $table->timestamps();

            $table->index('jenis_perubahan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('riwayat_jadwal_seleksi');
    }
};

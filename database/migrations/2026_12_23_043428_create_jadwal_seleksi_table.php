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
        Schema::create('jadwal_seleksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')
                ->unique()
                ->constrained('pengajuan_pendaftaran')
                ->cascadeOnDelete();

            $table->date('tanggal_seleksi');
            $table->time('jam_test');
            $table->time('jam_wawancara');

            $table->text('catatan')->nullable();

            // SCHEDULED, PRESENT, ABSENT,
            // RESCHEDULE_APPROVED, COMPLETED
            $table->string('status', 30)->default('SCHEDULED');

            // Pencatatan ketidakhadiran
            $table->text('alasan_tidak_hadir')->nullable();
            $table->text('catatan_konfirmasi')->nullable();

            // ID admin yang membuat jadwal
            $table->unsignedBigInteger('created_by')->nullable();

            // Persetujuan penjadwalan ulang
            $table->unsignedBigInteger('reschedule_approved_by')->nullable();
            $table->timestamp('reschedule_approved_at')->nullable();

            $table->timestamps();

            $table->index('status');
            $table->index('tanggal_seleksi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jadwal_seleksi');
    }
};

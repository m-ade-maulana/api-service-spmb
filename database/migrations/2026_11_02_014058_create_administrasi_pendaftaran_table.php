<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('administrasi_pendaftaran', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pengajuan_id')
                ->unique()
                ->constrained('pengajuan_pendaftaran')
                ->cascadeOnDelete();

            $table->string('status_administrasi', 30)
                ->default('MENUNGGU');

            $table->timestamp('batas_waktu')->nullable();

            $table->timestamp('tanggal_buka_tabungan')->nullable();

            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('admins')
                ->nullOnDelete();

            $table->timestamp('verified_at')->nullable();

            $table->text('catatan')->nullable();

            $table->timestamps();

            $table->index(
                ['status_administrasi', 'batas_waktu'],
                'administrasi_status_batas_waktu_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('administrasi_pendaftaran');
    }
};

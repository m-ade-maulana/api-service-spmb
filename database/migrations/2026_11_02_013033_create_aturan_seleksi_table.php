<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aturan_seleksi', function (Blueprint $table) {
            $table->id();

            $table->foreignId('tahun_ajaran_id')
                ->constrained('tahun_ajaran')
                ->restrictOnDelete();

            $table->string('nama_aturan', 100);

            $table->string('metode_perhitungan', 50)
                ->default('RATA_RATA');

            $table->json('konfigurasi_bobot')->nullable();

            $table->boolean('is_active')->default(false);

            $table->timestamps();

            $table->index(
                ['tahun_ajaran_id', 'is_active'],
                'aturan_seleksi_tahun_active_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aturan_seleksi');
    }
};

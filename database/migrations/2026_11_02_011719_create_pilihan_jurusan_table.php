<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pilihan_jurusan', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pengajuan_id')
                ->constrained('pengajuan_pendaftaran')
                ->cascadeOnDelete();

            $table->foreignId('jurusan_id')
                ->constrained('jurusan')
                ->restrictOnDelete();

            $table->unsignedTinyInteger('urutan');

            $table->timestamps();

            $table->unique(
                ['pengajuan_id', 'urutan'],
                'pilihan_jurusan_urutan_unique'
            );

            $table->unique(
                ['pengajuan_id', 'jurusan_id'],
                'pilihan_jurusan_jurusan_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pilihan_jurusan');
    }
};

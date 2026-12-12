<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_status_pendaftaran', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pengajuan_id')
                ->constrained('pengajuan_pendaftaran')
                ->cascadeOnDelete();

            $table->string('status_sebelumnya', 50)->nullable();
            $table->string('status_baru', 50);

            $table->text('catatan')->nullable();

            $table->foreignId('admin_id')
                ->nullable()
                ->constrained('admins')
                ->nullOnDelete();

            $table->timestamp('created_at')->useCurrent();

            $table->index(
                ['pengajuan_id', 'created_at'],
                'riwayat_pengajuan_created_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_status_pendaftaran');
    }
};

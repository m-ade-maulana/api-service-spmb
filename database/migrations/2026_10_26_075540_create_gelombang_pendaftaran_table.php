
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gelombang_pendaftaran', function (Blueprint $table) {
            $table->id();

            $table->foreignId('tahun_ajaran_id')
                ->constrained('tahun_ajaran')
                ->restrictOnDelete();

            $table->string('nama_gelombang', 50);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->boolean('is_active')->default(false);

            $table->timestamps();

            $table->unique(
                ['tahun_ajaran_id', 'nama_gelombang'],
                'gelombang_tahun_nama_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gelombang_pendaftaran');
    }
};

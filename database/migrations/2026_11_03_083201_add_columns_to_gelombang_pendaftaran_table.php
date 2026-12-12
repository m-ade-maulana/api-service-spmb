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
        Schema::table('gelombang_pendaftaran', function (Blueprint $table) {
            $table->foreignId('tahun_ajaran_id')
                ->constrained('tahun_ajaran')
                ->restrictOnDelete();

            $table->string('nama_gelombang', 50);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->boolean('is_active')->default(false);

            $table->unique(
                ['tahun_ajaran_id', 'nama_gelombang'],
                'gelombang_tahun_nama_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gelombang_pendaftaran', function (Blueprint $table) {
            $table->dropUnique('gelombang_tahun_nama_unique');
            $table->dropForeign('gelombang_pendaftaran_tahun_ajaran_id_foreign');
            $table->dropColumn([
                'tahun_ajaran_id',
                'nama_gelombang',
                'tanggal_mulai',
                'tanggal_selesai',
                'is_active'
            ]);
        });
    }
};

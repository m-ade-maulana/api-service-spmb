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
        Schema::table('detail_nilai_seleksi', function (Blueprint $table) {
            $table->unique(
                ['hasil_seleksi_id', 'komponen'],
                'detail_nilai_seleksi_komponen_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('detail_nilai_seleksi', function (Blueprint $table) {
            //
        });
    }
};

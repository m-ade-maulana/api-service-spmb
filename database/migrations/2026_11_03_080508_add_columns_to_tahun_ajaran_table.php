
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tahun_ajaran', function (Blueprint $table) {
            $table->string('nama_tahun_ajaran', 9)->unique();
            $table->year('tahun_mulai');
            $table->year('tahun_selesai');
            $table->boolean('is_active')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('tahun_ajaran', function (Blueprint $table) {
            $table->dropUnique(['nama_tahun_ajaran']);
            $table->dropColumn([
                'nama_tahun_ajaran',
                'tahun_mulai',
                'tahun_selesai',
                'is_active',
            ]);
        });
    }
};

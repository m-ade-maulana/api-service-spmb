<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('biodata_calon_siswa', function (Blueprint $table) {
            $table->string('agama', 30)
                ->nullable()
                ->after('jenis_kelamin');
        });
    }

    public function down(): void
    {
        Schema::table('biodata_calon_siswa', function (Blueprint $table) {
            $table->dropColumn('agama');
        });
    }
};

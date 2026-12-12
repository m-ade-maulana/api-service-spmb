<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nilai_raport_detail', function (Blueprint $table) {
            $table->id();

            $table->foreignId('nilai_raport_id')
                ->constrained('nilai_raport')
                ->cascadeOnDelete();

            $table->string('mata_pelajaran', 100);
            $table->unsignedTinyInteger('semester');
            $table->decimal('nilai', 5, 2);

            $table->timestamps();

            $table->unique(
                ['nilai_raport_id', 'mata_pelajaran', 'semester'],
                'nilai_raport_mapel_semester_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nilai_raport_detail');
    }
};

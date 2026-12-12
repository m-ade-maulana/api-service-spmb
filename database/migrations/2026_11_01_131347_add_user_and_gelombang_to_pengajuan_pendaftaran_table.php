<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan_pendaftaran', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->unique()
                ->after('id')
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('gelombang_id')
                ->nullable()
                ->after('user_id')
                ->constrained('gelombang_pendaftaran')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan_pendaftaran', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['gelombang_id']);

            $table->dropUnique(['user_id']);

            $table->dropColumn(['user_id', 'gelombang_id']);
        });
    }
};

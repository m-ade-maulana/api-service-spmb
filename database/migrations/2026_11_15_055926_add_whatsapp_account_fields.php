
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('initial_password')->nullable();
        });

        Schema::table('pengajuan_pendaftaran', function (Blueprint $table) {
            $table->timestamp('account_sent_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan_pendaftaran', function (Blueprint $table) {
            $table->dropColumn('account_sent_at');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('initial_password');
        });
    }
};

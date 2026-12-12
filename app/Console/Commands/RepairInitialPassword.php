<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\PengajuanPendaftaran;
use Illuminate\Support\Facades\DB;

class RepairInitialPassword extends Command
{
    protected $signature = 'spmb:repair-initial-password {tracking}';

    protected $description = 'Memperbaiki password awal akun SPMB lama';

    public function handle(): int
    {
        $tracking = $this->argument('tracking');

        $pengajuan = PengajuanPendaftaran::with([
            'user',
            'biodata',
        ])
            ->where('nomor_tracking', $tracking)
            ->first();

        if (!$pengajuan || !$pengajuan->user || !$pengajuan->biodata) {
            $this->error('Pengajuan, akun, atau biodata tidak ditemukan.');
            return self::FAILURE;
        }

        if ($pengajuan->user->initial_password) {
            $this->info('Password awal sudah tersedia.');
            return self::SUCCESS;
        }

        $tanggalLahir = $pengajuan->biodata->tanggal_lahir;

        if (!$tanggalLahir) {
            $this->error('Tanggal lahir tidak tersedia.');
            return self::FAILURE;
        }

        $password = $tanggalLahir->format('dmY');

        $pengajuan->user->initial_password = $password;
        $pengajuan->user->save();

        $this->info('Password awal berhasil diperbaiki.');
        $this->info('Nilai password tidak ditampilkan demi keamanan.');

        return self::SUCCESS;
    }
}

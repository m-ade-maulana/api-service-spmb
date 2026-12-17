<?php

namespace App\Services;

use App\Models\PengajuanPendaftaran;

class DashboardServices {

    // Fungsi mengambil statistik pengajuan untuk ditampilkan di dashboard admin.
    public function getStatistikPendaftaran(): array {
        $query = PengajuanPendaftaran::query();

        // Mengambil total pendaftar, jumlah yang menunggu verifikasi, diterima, dan ditolak
        // Menggunakan clone untuk menghindari modifikasi query asli saat menghitung status yang berbeda
        return [
            'total_pendaftar' => (clone $query)->count(),

            'menunggu_verifikasi' => (clone $query)
                ->where('status', 'PENDING_VERIFICATION')
                ->count(),

            'terverifikasi' => (clone $query)
                ->where('status', ['VERIFIED', 'COMPLETED'])
                ->count(),

            'diterima' => (clone $query)
                ->where('status', 'ACCEPTED')
                ->count(),

            'ditolak' => (clone $query)
                ->where('status', 'REJECTED')
                ->count(),
        ];
    }

    // Fungsi mengambil pendaftar Terbaru
    public function getPendaftarTerbaru() {

        return PengajuanPendaftaran::with([
            'biodata:id,pengajuan_id,nama_lengkap',
        ])
            ->select([
                'id',
                'nomor_tracking',
                'status',
                'created_at',
                'updated_at'
            ])
            ->latest()
            ->limit(10)
            ->get()
            ->map(function ($pengajuan) {
                return [
                    'id' => $pengajuan->id,
                    'nama_lengkap' => $pengajuan->biodata?->nama_lengkap ?? '-',
                    'nomor_tracking' => $pengajuan->nomor_tracking,
                    'status' => $pengajuan->status,
                    'tanggal_daftar' => $pengajuan->created_at?->format('Y-m-d H:i:s'),
                ];
            });
    }

}

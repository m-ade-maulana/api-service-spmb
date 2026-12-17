<?php

namespace App\Services;

use App\Models\User;
use App\Models\PengajuanPendaftaran;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VerifikasiServices {

    // Fungsi mengambil pendaftar Terbaru
    public function getPengajuanAkun() {

        return PengajuanPendaftaran::with([
            'biodata', 'dataOrangTua', 'dataPeriodik', 'nilaiRaport'
        ])
            ->select([
                'id',
                'nomor_tracking',
                'gelombang_id',
                'nik',
                'status',
                'created_at',
                'updated_at'
            ])
            ->latest()
            ->limit(10)
            ->get()
            ->map(function ($pengajuan) {

                // Hitung Rata-rata Nilai Raport jika datanya ada
                $rataRataRaport = null;
                if ($pengajuan->nilaiRaport) {
                    $nr = $pengajuan->nilaiRaport;
                    // Mengambil semua nilai dari kolom-kolom raport, lalu dicari rata-ratanya
                    $allValues = array_filter([
                        $nr->nilai_bahasa_indonesia_1, $nr->nilai_bahasa_indonesia_2, $nr->nilai_bahasa_indonesia_3, $nr->nilai_bahasa_indonesia_4, $nr->nilai_bahasa_indonesia_5,
                        $nr->nilai_bahasa_inggris_1, $nr->nilai_bahasa_inggris_2, $nr->nilai_bahasa_inggris_3, $nr->nilai_bahasa_inggris_4, $nr->nilai_bahasa_inggris_5,
                        $nr->nilai_matematika_1, $nr->nilai_matematika_2, $nr->nilai_matematika_3, $nr->nilai_matematika_4, $nr->nilai_matematika_5,
                    ]);

                    if (count($allValues) > 0) {
                        $rataRataRaport = round(array_sum($allValues) / count($allValues), 2);
                    }
                }
                return [
                    'id' => $pengajuan->id,
                    'nomor_tracking' => $pengajuan->nomor_tracking,
                    'nama_lengkap' => $pengajuan->biodata?->nama_lengkap ?? '-',
                    'nik' => $pengajuan->biodata?->nik ?? '-',
                    'gelombang_id' => $pengajuan->gelombang_id ?? '-',
                    'status' => $pengajuan->status,
                    'tanggal_daftar' => $pengajuan->created_at?->format('Y-m-d H:i:s'),

                    // Data Lengkap untuk Modal
                    'biodata' => $pengajuan->biodata,
                    'orang_tua' => $pengajuan->dataOrangTua,
                    'data_periodik' => $pengajuan->dataPeriodik,
                    'nilai_raport' => $pengajuan->nilaiRaport,
                    'rata_rata_raport' => $rataRataRaport ?? 0,
                ];
            });
    }

    /**
     *
     * @param string $tracking
     * @return PengajuanPendaftaran|null
     *
     */
    public function checkPengajuanAkun(string $tracking): ?PengajuanPendaftaran {
        return PengajuanPendaftaran::with(['user'])
            ->where('nomor_tracking', $tracking)->first();
    }

    /**
     *
     * @param string $tracking
     * @return PengajuanPendaftaran|null
     *
     */
    public function terimaPengajuanAkun(
        string $tracking,
        int $adminId
    ): PengajuanPendaftaran {
        return DB::transaction(function () use ($tracking, $adminId) {

            // Ambil pengajuan dan kunci record agar tidak diproses bersamaan
            $pengajuan = PengajuanPendaftaran::where(
                'nomor_tracking',
                $tracking
            )->lockForUpdate()->firstOrFail();

            // Cegah pembuatan akun ganda
            if ($pengajuan->status === 'VERIFIED' || $pengajuan->user_id) {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan ini sudah diverifikasi atau sudah memiliki akun.',
                ]);
            }

            // Ambil biodata calon siswa
            $biodata = $pengajuan->biodata;

            if (!$biodata) {
                throw ValidationException::withMessages([
                    'biodata' => 'Biodata calon siswa tidak ditemukan.',
                ]);
            }

            if (
                empty($biodata->nama_lengkap) ||
                empty($biodata->nik) ||
                empty($biodata->tanggal_lahir)
            ) {
                throw ValidationException::withMessages([
                    'biodata' => 'Nama, NIK, dan tanggal lahir wajib tersedia untuk membuat akun.',
                ]);
            }

            // Format password: hari-bulan-tahun tanpa strip
            // Contoh: 05-08-2010 menjadi 05082010
            $password = $biodata->tanggal_lahir->format('dmY');

            // 1. Buat akun user
            $user = User::create([
                'name' => $biodata->nama_lengkap,
                // 'email' => null,
                'username' => $biodata->nik,
                'password' => $password,
                'initial_password' => $password,
            ]);

            // 2. Update pengajuan setelah akun berhasil dibuat
            $pengajuan->update([
                'user_id' => $user->id,
                'status' => 'VERIFIED',
                'catatan_penolakan' => null,
                'bagian_perlu_perbaikan' => null,
                'verified_by' => $adminId,
                'verified_at' => now(),
            ]);

            return $pengajuan->fresh([
                'user',
                'biodata',
                'adminVerifikator',
            ]);
        });
    }


    /**
     * Menolak pengajuan pada tahap verifikasi akun.
     */
    public function tolakPengajuanAkun(string $tracking, string $catatan, int $adminId): PengajuanPendaftaran {
        return DB::transaction(function () use ($tracking, $catatan, $adminId) {

            $pengajuan = PengajuanPendaftaran::where(
                'nomor_tracking',
                $tracking
            )->lockForUpdate()->firstOrFail();

            // Jangan menolak pengajuan yang sudah diverifikasi atau memiliki akun.
            if ($pengajuan->status === 'VERIFIED' || $pengajuan->user_id) {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan ini sudah diverifikasi dan tidak dapat ditolak pada tahap ini.',
                ]);
            }

            // Jangan menerima catatan kosong.
            if (trim($catatan) === '') {
                throw ValidationException::withMessages([
                    'catatan_penolakan' => 'Alasan penolakan wajib diisi.',
                ]);
            }

            $pengajuan->update([
                'status' => 'REJECTED',
                'catatan_penolakan' => trim($catatan),
                'bagian_perlu_perbaikan' => null,
                'verified_by' => $adminId,
                'verified_at' => now(),
            ]);

            return $pengajuan->fresh([
                'user',
                'biodata',
                'adminVerifikator',
            ]);
        });
    }



}

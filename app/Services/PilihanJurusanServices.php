<?php

namespace App\Services;

use App\Models\User;
use App\Models\PengajuanPendaftaran;
use App\Models\Jurusan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PilihanJurusanServices
{
    /**
     * Mengambil daftar jurusan yang aktif.
     */
    public function getDaftarJurusan()
    {
        return Jurusan::query()
            ->where('is_active', true)
            ->orderBy('nama_jurusan')
            ->get([
                'id',
                'kode',
                'nama_jurusan',
                'deskripsi',
            ]);
    }

    /**
     * Mengambil pilihan jurusan milik pengguna.
     */
    public function getPilihan(User $user)
    {
        $pengajuan = $user->pengajuanPendaftaran;

        if (!$pengajuan) {
            throw new \Exception(
                'Data pengajuan pendaftaran tidak ditemukan.',
                404
            );
        }

        return $pengajuan->pilihanJurusan()
            ->with('jurusan:id,kode,nama_jurusan,deskripsi')
            ->orderBy('urutan')
            ->get();
    }

    /**
     * Menyimpan atau memperbarui dua pilihan jurusan.
     */
    public function simpanPilihan(
        User $user,
        int $pilihan1,
        int $pilihan2
    ) {
        $pengajuan = $user->pengajuanPendaftaran;

        if (!$pengajuan) {
            throw new \Exception(
                'Data pengajuan pendaftaran tidak ditemukan.',
                404
            );
        }

        if ($pilihan1 === $pilihan2) {
            throw ValidationException::withMessages([
                'pilihan_2' => [
                    'Pilihan jurusan kedua tidak boleh sama dengan pilihan pertama.'
                ],
            ]);
        }

        // Pastikan kedua jurusan tersedia dan aktif.
        $jumlahJurusanAktif = Jurusan::query()
            ->whereIn('id', [$pilihan1, $pilihan2])
            ->where('is_active', true)
            ->count();

        if ($jumlahJurusanAktif !== 2) {
            throw ValidationException::withMessages([
                'pilihan_jurusan' => [
                    'Salah satu jurusan tidak ditemukan atau sudah tidak aktif.'
                ],
            ]);
        }

        return DB::transaction(function () use (
            $pengajuan,
            $pilihan1,
            $pilihan2
        ) {
            // Kunci data pengajuan selama proses penyimpanan.
            $pengajuanTerkunci = PengajuanPendaftaran::query()
                ->whereKey($pengajuan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($pengajuanTerkunci->pilihanJurusan()->exists()) {
                throw ValidationException::withMessages([
                    'pilihan_jurusan' => [
                        'Pilihan jurusan sudah disimpan dan tidak dapat diubah kembali.'
                    ],
                ]);
            }

            // Hapus pilihan lama agar urutan dapat diperbarui.
            $pengajuanTerkunci->pilihanJurusan()->delete();

            // Simpan pilihan pertama.
            $pengajuanTerkunci->pilihanJurusan()->create([
                'jurusan_id' => $pilihan1,
                'urutan' => 1,
            ]);

            // Simpan pilihan kedua.
            $pengajuanTerkunci->pilihanJurusan()->create([
                'jurusan_id' => $pilihan2,
                'urutan' => 2,
            ]);

            return $pengajuanTerkunci->pilihanJurusan()
                ->with('jurusan:id,kode,nama_jurusan,deskripsi')
                ->orderBy('urutan')
                ->get();
        });
    }
}

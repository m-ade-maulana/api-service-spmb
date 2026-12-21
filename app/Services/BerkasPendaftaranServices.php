<?php

namespace App\Services;

use App\Models\BerkasPendaftaran;
use App\Models\User;
use App\Models\PengajuanPendaftaran;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Exception;

class BerkasPendaftaranServices
{
    /**
     * Upload atau mengganti berkas pendaftaran.
     */
    public function upload( User $user, string $jenisBerkas, UploadedFile $file): BerkasPendaftaran {

        // 1. Cari pengajuan milik user yang sedang login.
        $pengajuan = $user->pengajuanPendaftaran;

        if (!$pengajuan) {
            throw new Exception(
                'Data pengajuan pendaftaran tidak ditemukan.',
                404
            );
        }

        // 2. Pastikan pengajuan sudah diverifikasi admin.
        if ($pengajuan->status !== 'VERIFIED') {
            throw new Exception(
                'Pengajuan belum diverifikasi. Anda belum dapat mengunggah berkas.',
                403
            );
        }

        $disk = Storage::disk('local');

        // 3. Siapkan nama dan lokasi file.
        $extension = strtolower(
            $file->getClientOriginalExtension()
        );

        $namaFile = now()->format('Ymd')
            . '-' . $pengajuan->nik
            . '-' . $jenisBerkas
            . '-' . Str::uuid()
            . '.' . $extension;

        $directory = 'berkas-pendaftaran/'
            . $pengajuan->nomor_tracking;

        // 4. Simpan file baru ke storage privat.
        $pathFile = $file->storeAs(
            $directory,
            $namaFile,
            'local'
        );

        if (!$pathFile) {
            throw new Exception(
                'Gagal menyimpan file berkas.',
                500
            );
        }

        try {

            // 5. Simpan data ke database.
            $hasil = DB::transaction(function () use (
                $pengajuan,
                $user,
                $jenisBerkas,
                $file,
                $pathFile
            ) {

                // Cari berkas berdasarkan pengajuan dan jenisnya.
                $berkas = BerkasPendaftaran::where(
                    'pengajuan_id',
                    $pengajuan->id
                )
                ->where('jenis_berkas', $jenisBerkas)
                ->lockForUpdate()
                ->first();

                // Simpan path file lama untuk dihapus nanti.
                $pathLama = $berkas?->path_file;

                $data = [
                    'user_id' => $user->id,
                    'path_file' => $pathFile,
                    'nama_file_asli' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(),
                    'ukuran_file' => $file->getSize(),
                    'status_verifikasi' => 'PENDING',
                    'catatan_verifikasi' => null,
                    'verified_at' => null,
                    'verified_by' => null,
                ];

                if ($berkas) {

                    // Update berkas yang sudah ada.
                    $berkas->update($data);

                } else {

                    // Buat data berkas baru.
                    $berkas = BerkasPendaftaran::create([
                        'pengajuan_id' => $pengajuan->id,
                        'jenis_berkas' => $jenisBerkas,
                        ...$data,
                    ]);
                }

                return [
                    'berkas' => $berkas->fresh(),
                    'path_lama' => $pathLama,
                ];
            });

            // 6. Hapus file lama setelah transaksi berhasil.
            if (
                $hasil['path_lama'] &&
                $hasil['path_lama'] !== $pathFile
            ) {
                $disk->delete($hasil['path_lama']);
            }

            return $hasil['berkas'];

        } catch (Exception $e) {

            // 7. Jika transaksi gagal, hapus file baru.
            $disk->delete($pathFile);

            throw $e;
        }
    }

    public function getDaftarBerkas(User $user): array {
        $pengajuan = $user->pengajuanPendaftaran;

        if (!$pengajuan) {
            throw new Exception(
                'Data pengajuan pendaftaran tidak ditemukan.',
                404
            );
        }

        $jenisBerkas = [
            'ktp_orang_tua' => 'KTP Orang Tua/Wali',
            'kartu_keluarga' => 'Kartu Keluarga',
            'akta_kelahiran' => 'Akta Kelahiran',
            'foto_diri' => 'Foto Diri',
        ];

        $berkasTersimpan = $pengajuan->berkasPendaftaran()
            ->get()
            ->keyBy('jenis_berkas');

        $hasil = [];

        foreach ($jenisBerkas as $kode => $nama) {
            $berkas = $berkasTersimpan->get($kode);

            $hasil[] = [
                'id' => $berkas?->id,
                'jenis_berkas' => $kode,
                'nama_berkas' => $nama,
                'sudah_upload' => (bool) $berkas,
                'nama_file_asli' => $berkas?->nama_file_asli,
                'mime_type' => $berkas?->mime_type,
                'ukuran_file' => $berkas?->ukuran_file,
                'status_verifikasi' => $berkas?->status_verifikasi,
                'catatan_verifikasi' => $berkas?->catatan_verifikasi,
                'uploaded_at' => $berkas?->created_at,
            ];
        }

        return $hasil;
    }

    /**
     * Mengambil daftar pengajuan yang memiliki berkas untuk diverifikasi admin.
     */
    public function getDaftarVerifikasiBerkas() {
        $daftarPengajuan = PengajuanPendaftaran::query()
            ->with([
                'biodata:id,pengajuan_id,nama_lengkap,nik',

                'berkasPendaftaran:id,pengajuan_id,jenis_berkas,nama_file_asli,mime_type,ukuran_file,status_verifikasi,catatan_verifikasi,created_at,verified_at',
            ])
            ->where('status', 'VERIFIED')
            ->whereHas('berkasPendaftaran')
            ->latest()
            ->paginate(10);

        // Ubah data agar response lebih sederhana untuk frontend.
        $daftarPengajuan->getCollection()->transform(
            function ($pengajuan) {

                $berkas = $pengajuan->berkasPendaftaran;

                return [
                    'id' => $pengajuan->id,
                    'nomor_tracking' => $pengajuan->nomor_tracking,
                    'nik' => $pengajuan->nik,
                    'nama_lengkap' => $pengajuan->biodata?->nama_lengkap,
                    'status_pengajuan' => $pengajuan->status,

                    'total_berkas' => $berkas->count(),

                    'sudah_diverifikasi' => $berkas
                        ->whereIn('status_verifikasi', ['ACCEPTED', 'REJECTED'])
                        ->count(),

                    'menunggu_verifikasi' => $berkas
                        ->where('status_verifikasi', 'PENDING')
                        ->count(),

                    'ditolak' => $berkas
                        ->where('status_verifikasi', 'REJECTED')
                        ->count(),

                    'berkas' => $berkas->map(function ($item) {
                        return [
                            'id' => $item->id,
                            'jenis_berkas' => $item->jenis_berkas,
                            'nama_file_asli' => $item->nama_file_asli,
                            'mime_type' => $item->mime_type,
                            'ukuran_file' => $item->ukuran_file,
                            'status_verifikasi' => $item->status_verifikasi,
                            'catatan_verifikasi' => $item->catatan_verifikasi,
                            'uploaded_at' => $item->created_at,
                            'verified_at' => $item->verified_at,
                        ];
                    })->values(),
                ];
            }
        );

        return $daftarPengajuan;
    }

    public function previewBerkasAdmin(int $id)
    {
        $berkas = BerkasPendaftaran::find($id);

        if (!$berkas) {
            throw new Exception('Data berkas tidak ditemukan.', 404);
        }

        $path = Storage::disk('local')->path($berkas->path_file);

        if (!file_exists($path)) {
            throw new Exception('File berkas tidak ditemukan di storage.', 404);
        }

        $mimeType = $berkas->mime_type;

        $allowedMimeTypes = [
            'application/pdf',
            'image/jpeg',
            'image/png',
        ];

        if (!in_array($mimeType, $allowedMimeTypes, true)) {
            throw new Exception('Format file tidak dapat ditampilkan.', 415);
        }

        return response()->file($path, [
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function verifikasiBerkasAdmin(
        int $id,
        int $adminId,
        string $status,
        ?string $catatan = null
    ): BerkasPendaftaran {

        if (!in_array($status, ['ACCEPTED', 'REJECTED'], true)) {
            throw new Exception('Status verifikasi tidak valid.', 422);
        }

        if ($status === 'REJECTED' && empty(trim($catatan ?? ''))) {
            throw new Exception('Catatan penolakan wajib diisi.', 422);
        }

        return DB::transaction(function () use (
            $id,
            $adminId,
            $status,
            $catatan
        ) {
            $berkas = BerkasPendaftaran::where('id', $id)
                ->lockForUpdate()
                ->first();

            if (!$berkas) {
                throw new Exception('Data berkas tidak ditemukan.', 404);
            }

            if ($berkas->status_verifikasi !== 'PENDING') {
                throw new Exception(
                    'Berkas ini sudah diverifikasi sebelumnya.',
                    422
                );
            }

            $berkas->update([
                'status_verifikasi' => $status,
                'catatan_verifikasi' => $status === 'REJECTED'
                    ? trim($catatan)
                    : null,
                'verified_at' => now(),
                'verified_by' => $adminId,
            ]);

            return $berkas->fresh();
        });
    }
}

<?php

namespace App\Services;

use App\Models\GelombangPendaftaran;
use App\Models\PengajuanPendaftaran;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

use Carbon\Carbon;

class RegistrasiServices
{
    /**
     * Proses penyimpanan pengajuan pendaftaran.
     */
    public function insertPengajuan(array $data): PengajuanPendaftaran
    {
        return DB::transaction(function () use ($data) {

            $biodata = $data['biodata'];

            // Periksa apakah pengajuan ini merupakan pengiriman ulang.
            $existing = PengajuanPendaftaran::where(
                'client_submission_id',
                $data['client_submission_id']
            )->lockForUpdate()->first();

            if ($existing) {

                // Pastikan NIK sesuai dengan pengajuan sebelumnya.
                if ($existing->nik !== $biodata['nik']) {
                    throw ValidationException::withMessages([
                        'client_submission_id' =>
                            'ID pengiriman sudah digunakan untuk pengajuan lain.',
                    ]);
                }

                return $existing->load([
                    'biodata',
                    'orangTua',
                    'periodik',
                    'nilaiRaport',
                ]);
            }

            //Ambil waktu sekarang
            $now = Carbon::now();

            // Cari gelombang yang aktif berdasarkan kriteria tanggal
            $gelombangAktif = GelombangPendaftaran::where('is_active', true)
                ->whereDate('tanggal_mulai', '<=', $now)
                ->whereDate('tanggal_selesai', '>=', $now)
                ->first();

            if (!$gelombangAktif) {
                throw ValidationException::withMessages([
                    'message' => 'Maaf, pendaftaran saat ini sudah tutup atau belum dibuka kembali, silahkan menghubungi sekolah.'
                ]);
            }

            try {
                // Buat pengajuan baru.
                $pengajuan = PengajuanPendaftaran::create([
                    'client_submission_id' => $data['client_submission_id'],
                    'nomor_tracking' => $this->buatNomorTracking(),
                    'gelombang_id' => $gelombangAktif->id,
                    'nik' => $biodata['nik'],
                    'status' => 'PENDING_VERIFICATION',
                ]);

                // Simpan biodata calon siswa.
                $pengajuan->biodata()->create([
                    'nama_lengkap' => $biodata['namaLengkap'],
                    'nik' => $biodata['nik'],
                    'nomor_kk' => $biodata['kk'],
                    'jenis_kelamin' => $biodata['jenisKelamin'],
                    'agama' => $biodata['agama'],
                    'tempat_lahir' => $biodata['tempatLahir'],
                    'tanggal_lahir' => $biodata['tanggalLahir'],
                    'nomor_telepon' => $biodata['nomorTelepon'] ?? null,
                    'provinsi' => $biodata['provinsi'],
                    'kabupaten_kota' => $biodata['kabupatenKota'],
                    'kecamatan' => $biodata['kecamatan'],
                    'kelurahan' => $biodata['kelurahan'],
                    'alamat' => $biodata['alamat'],
                    'nisn' => $biodata['nisn'] ?? null,
                    'kabupaten_sekolah' => $biodata['kabupatenSekolah'],
                    'asal_sekolah_id' => $biodata['asalSekolah']['id'] ?? null,
                ]);

                // Simpan data orang tua.
                $orangTua = $data['data_orang_tua'];

                $pengajuan->dataOrangTua()->create([
                    'nama_ayah' => $orangTua['nama_ayah'],
                    'nik_ayah' => $orangTua['nik_ayah'],
                    'pekerjaan_ayah' => $orangTua['pekerjaan_ayah'],
                    'pendidikan_ayah' => $orangTua['pendidikan_ayah'],
                    'penghasilan_ayah' => $orangTua['penghasilan_ayah'],
                    'status_ayah' => $orangTua['status_ayah'],
                    'tahun_lahir_ayah' => $orangTua['tahun_lahir_ayah'],
                    'nomor_telepon_ayah' => $orangTua['nomor_telepon_ayah'],

                    'nama_ibu' => $orangTua['nama_ibu'],
                    'nik_ibu' => $orangTua['nik_ibu'],
                    'pekerjaan_ibu' => $orangTua['pekerjaan_ibu'],
                    'pendidikan_ibu' => $orangTua['pendidikan_ibu'],
                    'penghasilan_ibu' => $orangTua['penghasilan_ibu'],
                    'status_ibu' => $orangTua['status_ibu'],
                    'tahun_lahir_ibu' => $orangTua['tahun_lahir_ibu'],
                    'nomor_telepon_ibu' => $orangTua['nomor_telepon_ibu'],
                ]);

                // Simpan data periodik.
                $periodik = $data['data_periodik'];

                $pengajuan->dataPeriodik()->create([
                    'tinggi_badan' => $periodik['tinggi_badan'],
                    'berat_badan' => $periodik['berat_badan'],
                    'jarak_tempuh' => $periodik['jarak_rumah_ke_sekolah'],
                    'waktu_tempuh' => $periodik['waktu_tempuh_ke_sekolah'],
                    'jumlah_saudara_kandung' => $periodik['jumlah_saudara'],
                ]);

                // Simpan nilai rapor pada struktur kolom lama.
                $nilai = $data['nilai_raport'];

                $pengajuan->nilaiRaport()->create([
                    'nilai_bahasa_indonesia_1' => $nilai['semester_1']['bahasa_indonesia'],
                    'nilai_matematika_1' => $nilai['semester_1']['matematika'],
                    'nilai_bahasa_inggris_1' => $nilai['semester_1']['bahasa_inggris'],

                    'nilai_bahasa_indonesia_2' => $nilai['semester_2']['bahasa_indonesia'],
                    'nilai_matematika_2' => $nilai['semester_2']['matematika'],
                    'nilai_bahasa_inggris_2' => $nilai['semester_2']['bahasa_inggris'],

                    'nilai_bahasa_indonesia_3' => $nilai['semester_3']['bahasa_indonesia'],
                    'nilai_matematika_3' => $nilai['semester_3']['matematika'],
                    'nilai_bahasa_inggris_3' => $nilai['semester_3']['bahasa_inggris'],

                    'nilai_bahasa_indonesia_4' => $nilai['semester_4']['bahasa_indonesia'],
                    'nilai_matematika_4' => $nilai['semester_4']['matematika'],
                    'nilai_bahasa_inggris_4' => $nilai['semester_4']['bahasa_inggris'],

                    'nilai_bahasa_indonesia_5' => $nilai['semester_5']['bahasa_indonesia'],
                    'nilai_matematika_5' => $nilai['semester_5']['matematika'],
                    'nilai_bahasa_inggris_5' => $nilai['semester_5']['bahasa_inggris'],
                ]);

                // Kembalikan pengajuan beserta relasinya.
                return $pengajuan->load([
                    'biodata',
                    'dataOrangTua',
                    'dataPeriodik',
                    'nilaiRaport',
                ], 200);
            } catch (\Exception $e) {
                throw ValidationException::withMessages([
                    'message' => 'Sistem error : ' . $e->getMessage()
                ]);
            }
        });
    }

    /**
     * Membuat nomor tracking unik.
     */
    private function buatNomorTracking(): string
    {
        do {
            // $nomor = 'TRK-' . strtoupper(Str::random(12));
            $nomor = 'TRK-' . bin2hex(random_bytes(6));
        } while (
            PengajuanPendaftaran::where(
                'nomor_tracking',
                $nomor
            )->exists()
        );

        return $nomor;
    }
}

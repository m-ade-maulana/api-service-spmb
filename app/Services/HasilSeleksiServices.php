<?php

namespace App\Services;


use App\Models\AturanSeleksi;
use App\Models\DetailNilaiSeleksi;
use App\Models\HasilSeleksi;
use App\Models\PengajuanPendaftaran;
use App\Models\HasilSeleksiDetail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class HasilSeleksiServices
{
    private const KOMPONEN_WAJIB = [
        'CBT',
        'WAWANCARA',
    ];

    /**
     * Membuat hasil seleksi awal untuk peserta.
     */
    public function buatHasilSeleksi(int $pengajuanId): HasilSeleksi
    {
        return DB::transaction(function () use ($pengajuanId) {

            $pengajuan = PengajuanPendaftaran::with([
                'gelombangPendaftaran',
                'jadwalSeleksi',
                'pilihanJurusan',
            ])
                ->lockForUpdate()
                ->findOrFail($pengajuanId);

            if ($pengajuan->status !== 'COMPLETED') {
                throw ValidationException::withMessages([
                    'pengajuan' => 'Peserta belum menyelesaikan proses pendaftaran.',
                ]);
            }

            if (
                !$pengajuan->jadwalSeleksi ||
                $pengajuan->jadwalSeleksi->status !== 'COMPLETED'
            ) {
                throw ValidationException::withMessages([
                    'jadwal' => 'Test dan wawancara peserta belum selesai.',
                ]);
            }

            if ($pengajuan->pilihanJurusan->isEmpty()) {
                throw ValidationException::withMessages([
                    'jurusan' => 'Peserta belum memiliki pilihan jurusan.',
                ]);
            }

            // Cegah pembuatan hasil seleksi ganda.
            $hasilLama = HasilSeleksi::where(
                'pengajuan_id',
                $pengajuan->id
            )->first();

            if ($hasilLama) {
                return $hasilLama;
            }

            $tahunAjaranId = $pengajuan
                ->gelombangPendaftaran
                ->tahun_ajaran_id ?? null;

            if (!$tahunAjaranId) {
                throw ValidationException::withMessages([
                    'tahun_ajaran' => 'Tahun ajaran peserta tidak ditemukan.',
                ]);
            }

            // Aturan harus aktif pada tahun ajaran peserta.
            $aturanAktif = AturanSeleksi::where(
                'tahun_ajaran_id',
                $tahunAjaranId
            )
                ->where('is_active', true)
                ->lockForUpdate()
                ->get();

            if ($aturanAktif->count() !== 1) {
                throw ValidationException::withMessages([
                    'aturan_seleksi' => $aturanAktif->isEmpty()
                        ? 'Aturan seleksi aktif belum tersedia untuk tahun ajaran ini.'
                        : 'Terdapat lebih dari satu aturan seleksi aktif untuk tahun ajaran ini.',
                ]);
            }

            $aturan = $aturanAktif->first();

            $bobot = $aturan->konfigurasi_bobot ?? [];

            if (
                !isset($bobot['CBT'], $bobot['WAWANCARA']) ||
                (float) $bobot['CBT'] !== 60.0 ||
                (float) $bobot['WAWANCARA'] !== 40.0
            ) {
                throw ValidationException::withMessages([
                    'konfigurasi_bobot' => 'Konfigurasi bobot seleksi harus CBT 60% dan Wawancara 40%.',
                ]);
            }

            return HasilSeleksi::create([
                'pengajuan_id' => $pengajuan->id,
                'aturan_seleksi_id' => $aturan->id,
                'status_hasil' => 'PROSES',
            ]);
        });
    }

    /**
     * Menyimpan atau memperbarui nilai CBT / WAWANCARA.
     */
    public function simpanNilaiKomponen(
        int $hasilSeleksiId,
        string $komponen,
        float $nilai
    ): HasilSeleksi {
        $komponen = strtoupper($komponen);

        if (!in_array($komponen, self::KOMPONEN_WAJIB, true)) {
            throw ValidationException::withMessages([
                'komponen' => 'Komponen hanya boleh CBT atau WAWANCARA.',
            ]);
        }

        if ($nilai < 0 || $nilai > 100) {
            throw ValidationException::withMessages([
                'nilai' => 'Nilai harus berada pada rentang 0 sampai 100.',
            ]);
        }

        return DB::transaction(function () use (
            $hasilSeleksiId,
            $komponen,
            $nilai
        ) {
            $hasil = HasilSeleksi::with('aturanSeleksi')
                ->lockForUpdate()
                ->findOrFail($hasilSeleksiId);

            if ($hasil->status_hasil !== 'PROSES') {
                throw ValidationException::withMessages([
                    'hasil' => 'Hasil seleksi sudah ditetapkan dan tidak dapat diubah.',
                ]);
            }

            $konfigurasi = $hasil->aturanSeleksi->konfigurasi_bobot ?? [];

            $bobot = $konfigurasi[$komponen] ?? null;

            if (!is_numeric($bobot)) {
                throw ValidationException::withMessages([
                    'bobot' => "Bobot komponen {$komponen} belum dikonfigurasi.",
                ]);
            }

            $bobot = (float) $bobot;

            $nilaiTerbobot = $nilai * ($bobot / 100);

            DetailNilaiSeleksi::updateOrCreate(
                [
                    'hasil_seleksi_id' => $hasil->id,
                    'komponen' => $komponen,
                ],
                [
                    'nilai' => $nilai,
                    'bobot' => $bobot,
                    'nilai_terbobot' => $nilaiTerbobot,
                ]
            );

            $detailNilai = DetailNilaiSeleksi::where(
                'hasil_seleksi_id',
                $hasil->id
            )->get();

            $komponenTersedia = $detailNilai
                ->pluck('komponen')
                ->all();

            $semuaKomponenTersedia = collect(self::KOMPONEN_WAJIB)
                ->every(fn ($item) => in_array(
                    $item,
                    $komponenTersedia,
                    true
                ));

            if ($semuaKomponenTersedia) {
                $nilaiAkhir = $detailNilai->sum(
                    fn ($item) => (float) $item->nilai_terbobot
                );

                $hasil->update([
                    'nilai_akhir' => round($nilaiAkhir, 2),
                ]);
            }

            return $hasil->fresh([
                'aturanSeleksi',
                'detailNilaiSeleksi',
            ]);
        });
    }

    /**
     * Menetapkan hasil akhir seleksi oleh admin.
     */
    public function tetapkanHasilSeleksi(
        int $hasilSeleksiId,
        string $keputusan,
        ?int $jurusanDiterimaId,
        ?string $persetujuanPilihanKedua,
        int $adminId
    ): HasilSeleksi {
        $keputusan = strtoupper($keputusan);

        if (!in_array($keputusan, ['DITERIMA', 'DITOLAK'], true)) {
            throw ValidationException::withMessages([
                'keputusan' => 'Keputusan hanya boleh DITERIMA atau DITOLAK.',
            ]);
        }

        return DB::transaction(function () use (
            $hasilSeleksiId,
            $keputusan,
            $jurusanDiterimaId,
            $persetujuanPilihanKedua,
            $adminId
        ) {
            $hasil = HasilSeleksi::with([
                'pengajuan.pilihanJurusan',
                'detailNilaiSeleksi',
            ])
                ->lockForUpdate()
                ->findOrFail($hasilSeleksiId);

            if ($hasil->status_hasil !== 'PROSES') {
                throw ValidationException::withMessages([
                    'hasil' => 'Hasil seleksi sudah ditetapkan sebelumnya.',
                ]);
            }

            // Pastikan kedua komponen nilai sudah tersedia.
            $komponenTersedia = $hasil->detailNilaiSeleksi
                ->pluck('komponen')
                ->all();

            foreach (self::KOMPONEN_WAJIB as $komponen) {
                if (!in_array($komponen, $komponenTersedia, true)) {
                    throw ValidationException::withMessages([
                        'nilai' => "Nilai {$komponen} belum tersedia.",
                    ]);
                }
            }

            if ($hasil->nilai_akhir === null) {
                throw ValidationException::withMessages([
                    'nilai_akhir' => 'Nilai akhir belum dihitung.',
                ]);
            }

            $pengajuan = $hasil->pengajuan;

            if (!$pengajuan || $pengajuan->status !== 'COMPLETED') {
                throw ValidationException::withMessages([
                    'pengajuan' => 'Status pengajuan tidak memenuhi syarat penetapan.',
                ]);
            }

            $pilihanJurusan = $pengajuan->pilihanJurusan
                ->sortBy('urutan')
                ->values();

            if ($keputusan === 'DITERIMA') {
                if (!$jurusanDiterimaId) {
                    throw ValidationException::withMessages([
                        'jurusan_diterima_id' => 'Jurusan yang diterima wajib dipilih.',
                    ]);
                }

                $pilihanTerpilih = $pilihanJurusan->firstWhere(
                    'jurusan_id',
                    $jurusanDiterimaId
                );

                if (!$pilihanTerpilih) {
                    throw ValidationException::withMessages([
                        'jurusan_diterima_id' => 'Jurusan bukan bagian dari pilihan peserta.',
                    ]);
                }

                // Pilihan kedua membutuhkan persetujuan peserta.
                if (
                    $pilihanTerpilih->urutan === 2 &&
                    empty(trim((string) $persetujuanPilihanKedua))
                ) {
                    throw ValidationException::withMessages([
                        'persetujuan_pilihan_kedua' =>
                            'Catatan persetujuan peserta untuk pilihan kedua wajib diisi.',
                    ]);
                }
            } else {
                if ($jurusanDiterimaId !== null) {
                    throw ValidationException::withMessages([
                        'jurusan_diterima_id' =>
                            'Peserta yang ditolak tidak boleh memiliki jurusan diterima.',
                    ]);
                }
            }

            // Simpan detail keputusan untuk setiap pilihan jurusan.
            foreach ($pilihanJurusan as $pilihan) {
                $diterima = $keputusan === 'DITERIMA'
                    && (int) $pilihan->jurusan_id === (int) $jurusanDiterimaId;

                $catatan = null;

                if ($diterima && $pilihan->urutan === 2) {
                    $catatan = 'Peserta menyetujui penempatan pada pilihan kedua. '
                        . trim($persetujuanPilihanKedua);
                }

                if ($keputusan === 'DITOLAK') {
                    $statusDetail = 'DITOLAK';
                } else {
                    $statusDetail = $diterima
                        ? 'DITERIMA'
                        : 'TIDAK_DIPILIH';
                }

                HasilSeleksiDetail::updateOrCreate(
                    [
                        'hasil_seleksi_id' => $hasil->id,
                        'jurusan_id' => $pilihan->jurusan_id,
                    ],
                    [
                        'urutan_pilihan' => $pilihan->urutan,
                        'nilai_akhir' => $hasil->nilai_akhir,
                        'status' => $statusDetail,
                        'catatan' => $catatan,
                    ]
                );
            }

            $statusSebelumnya = $pengajuan->status;

            // Tetapkan hasil seleksi.
            $hasil->update([
                'jurusan_diterima_id' => $keputusan === 'DITERIMA'
                    ? $jurusanDiterimaId
                    : null,
                'status_hasil' => $keputusan,
                'diproses_at' => now(),
            ]);

            // Perbarui status pengajuan.
            $pengajuan->update([
                'status' => $keputusan,
            ]);

            // Catat riwayat perubahan status.
            DB::table('riwayat_status_pendaftaran')->insert([
                'pengajuan_id' => $pengajuan->id,
                'status_sebelumnya' => $statusSebelumnya,
                'status_baru' => $keputusan,
                'catatan' => 'Penetapan hasil seleksi: ' . $keputusan,
                'admin_id' => $adminId,
                'created_at' => now(),
            ]);

            return $hasil->fresh([
                'pengajuan',
                'jurusanDiterima',
                'aturanSeleksi',
                'detailNilaiSeleksi',
                'hasilSeleksidetail.jurusan',
            ]);
        });
    }

    /**
     * Daftar hasil seleksi untuk admin.
     */
    public function getDaftarHasilSeleksi(int $perPage = 10)
    {
        return HasilSeleksi::with([
            'pengajuan.biodata',
            'pengajuan.gelombangPendaftaran',
            'pengajuan.pilihanJurusan.jurusan',
            'jurusanDiterima',
            'aturanSeleksi',
            'detailNilaiSeleksi',
        ])
            ->latest()
            ->paginate($perPage);
    }

    /**
     * Detail hasil seleksi peserta.
     */
    public function getDetailHasilSeleksi(int $hasilSeleksiId): HasilSeleksi
    {
        return HasilSeleksi::with([
            'pengajuan.biodata',
            'pengajuan.dataOrangTua',
            'pengajuan.gelombangPendaftaran',
            'pengajuan.pilihanJurusan.jurusan',
            'jurusanDiterima',
            'aturanSeleksi',
            'detailNilaiSeleksi',
            'hasilSeleksidetail.jurusan',
        ])->findOrFail($hasilSeleksiId);
    }

}

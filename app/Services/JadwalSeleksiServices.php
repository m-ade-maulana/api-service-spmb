<?php

namespace App\Services;

use App\Models\JadwalSeleksi;
use App\Models\PengajuanPendaftaran;
use App\Models\RiwayatJadwalSeleksi;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JadwalSeleksiServices
{
    private const BERKAS_WAJIB = [
        'ktp_orang_tua',
        'kartu_keluarga',
        'foto_diri',
        'akta_kelahiran',
    ];
    /**
     * Menampilkan daftar jadwal seleksi.
     */
    public function getDaftarJadwal(int $perPage = 10)
    {
        return JadwalSeleksi::with([
            'pengajuan.biodata',
            'pengajuan.pilihanJurusan.jurusan',
            'pengajuan.berkasPendaftaran',
            'riwayat',
        ])
            ->latest()
            ->paginate($perPage);
    }

    /**
     * Membuat jadwal pertama untuk peserta.
     * Status pengajuan berubah menjadi COMPLETED
     * setelah seluruh persyaratan terpenuhi.
     */
    public function buatJadwal(array $data, ?int $adminId = null)
    {
        return DB::transaction(function () use ($data, $adminId) {

            // 1. Ambil dan kunci data pengajuan.
            $pengajuan = PengajuanPendaftaran::whereKey(
                $data['pengajuan_id']
            )->lockForUpdate()->firstOrFail();

            // 2. Pastikan status pengajuan VERIFIED.
            if ($pengajuan->status !== 'VERIFIED') {
                throw ValidationException::withMessages([
                    'pengajuan_id' => [
                        'Pengajuan harus berstatus VERIFIED sebelum dijadwalkan.'
                    ]
                ]);
            }

            // 3. Pastikan peserta sudah memilih jurusan.
            if (!$pengajuan->pilihanJurusan()->exists()) {
                throw ValidationException::withMessages([
                    'pengajuan_id' => [
                        'Peserta belum melengkapi pilihan jurusan.'
                    ]
                ]);
            }

            // 4. Periksa seluruh berkas wajib.
            $berkasPeserta = $pengajuan->berkasPendaftaran()
                ->whereIn('jenis_berkas', self::BERKAS_WAJIB)
                ->lockForUpdate()
                ->get()
                ->keyBy('jenis_berkas');

            $berkasBelumValid = [];

            foreach (self::BERKAS_WAJIB as $jenisBerkas) {

                $berkas = $berkasPeserta->get($jenisBerkas);

                if (!$berkas || $berkas->status_verifikasi !== 'ACCEPTED') {
                    $berkasBelumValid[] = $jenisBerkas;
                }
            }

            if (!empty($berkasBelumValid)) {
                throw ValidationException::withMessages([
                    'berkas' => [
                        'Masih terdapat berkas yang belum valid: '
                        . implode(', ', $berkasBelumValid)
                    ]
                ]);
            }

            // 5. Pastikan peserta belum memiliki jadwal.
            $jadwal = JadwalSeleksi::where(
                'pengajuan_id',
                $pengajuan->id
            )->lockForUpdate()->first();

            if ($jadwal) {
                throw ValidationException::withMessages([
                    'pengajuan_id' => [
                        'Peserta sudah memiliki jadwal seleksi.'
                    ]
                ]);
            }

            // 6. Buat jadwal tes dan wawancara.
            $jadwal = JadwalSeleksi::create([
                'pengajuan_id' => $pengajuan->id,
                'tanggal_seleksi' => $data['tanggal_seleksi'],
                'jam_test' => $data['jam_test'],
                'jam_wawancara' => $data['jam_wawancara'],
                'catatan' => $data['catatan'] ?? null,
                'status' => 'SCHEDULED',
                'created_by' => $adminId,
            ]);

            // 7. Simpan riwayat pembuatan jadwal.
            RiwayatJadwalSeleksi::create([
                'jadwal_seleksi_id' => $jadwal->id,
                'jenis_perubahan' => 'CREATED',
                'tanggal_seleksi_baru' => $jadwal->tanggal_seleksi,
                'jam_test_baru' => $jadwal->jam_test,
                'jam_wawancara_baru' => $jadwal->jam_wawancara,
                'dibuat_oleh' => $adminId,
            ]);

            // 8. Ubah status pengajuan menjadi COMPLETED.
            $pengajuan->update([
                'status' => 'COMPLETED',
            ]);

            // 9. Kembalikan data jadwal beserta relasinya.
            return $jadwal->load([
                'pengajuan',
                'riwayat',
            ]);
        });
    }

    /**
     * Mencatat kehadiran peserta.
     */
    public function catatKehadiran(
        int $jadwalId,
        string $status,
        ?string $alasan = null,
        ?int $adminId = null
    ) {
        if (!in_array($status, ['PRESENT', 'ABSENT'], true)) {
            throw ValidationException::withMessages([
                'status' => ['Status kehadiran tidak valid.']
            ]);
        }

        return DB::transaction(function () use (
            $jadwalId,
            $status,
            $alasan
        ) {
            $jadwal = JadwalSeleksi::whereKey($jadwalId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($jadwal->status !== 'SCHEDULED') {
                throw ValidationException::withMessages([
                    'status' => [
                        'Kehadiran hanya dapat dicatat pada jadwal yang masih aktif.'
                    ]
                ]);
            }

            if ($status === 'ABSENT' && blank($alasan)) {
                throw ValidationException::withMessages([
                    'alasan_tidak_hadir' => [
                        'Alasan ketidakhadiran wajib diisi.'
                    ]
                ]);
            }

            $jadwal->update([
                'status' => $status,
                'alasan_tidak_hadir' => $status === 'ABSENT'
                    ? $alasan
                    : null,
            ]);

            return $jadwal->fresh('pengajuan', 'riwayat');
        });
    }

    /**
     * Admin menyetujui konfirmasi penjadwalan ulang.
     */
    public function setujuiPenjadwalanUlang(
        int $jadwalId,
        string $catatanKonfirmasi,
        int $adminId
    ) {
        return DB::transaction(function () use (
            $jadwalId,
            $catatanKonfirmasi,
            $adminId
        ) {
            $jadwal = JadwalSeleksi::whereKey($jadwalId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($jadwal->status !== 'ABSENT') {
                throw ValidationException::withMessages([
                    'status' => [
                        'Persetujuan hanya dapat diberikan kepada peserta yang tidak hadir.'
                    ]
                ]);
            }

            $jadwal->update([
                'status' => 'RESCHEDULE_APPROVED',
                'catatan_konfirmasi' => $catatanKonfirmasi,
                'reschedule_approved_by' => $adminId,
                'reschedule_approved_at' => now(),
            ]);

            return $jadwal->fresh('pengajuan', 'riwayat');
        });
    }

    /**
     * Mengatur jadwal ulang setelah disetujui admin.
     */
    public function ubahJadwal(
        int $jadwalId,
        array $data,
        ?int $adminId = null
    ) {
        return DB::transaction(function () use (
            $jadwalId,
            $data,
            $adminId
        ) {
            $jadwal = JadwalSeleksi::whereKey($jadwalId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($jadwal->status !== 'RESCHEDULE_APPROVED') {
                throw ValidationException::withMessages([
                    'status' => [
                        'Jadwal ulang belum mendapat persetujuan panitia.'
                    ]
                ]);
            }

            // Simpan jadwal lama dan jadwal baru.
            RiwayatJadwalSeleksi::create([
                'jadwal_seleksi_id' => $jadwal->id,
                'jenis_perubahan' => 'RESCHEDULED',

                'tanggal_seleksi_lama' => $jadwal->tanggal_seleksi,
                'jam_test_lama' => $jadwal->jam_test,
                'jam_wawancara_lama' => $jadwal->jam_wawancara,

                'tanggal_seleksi_baru' => $data['tanggal_seleksi'],
                'jam_test_baru' => $data['jam_test'],
                'jam_wawancara_baru' => $data['jam_wawancara'],

                'alasan_perubahan' => $jadwal->alasan_tidak_hadir,
                'catatan_konfirmasi' => $jadwal->catatan_konfirmasi,

                'disetujui_oleh' => $jadwal->reschedule_approved_by,
                'disetujui_pada' => $jadwal->reschedule_approved_at,
                'dibuat_oleh' => $adminId,
            ]);

            $jadwal->update([
                'tanggal_seleksi' => $data['tanggal_seleksi'],
                'jam_test' => $data['jam_test'],
                'jam_wawancara' => $data['jam_wawancara'],
                'catatan' => $data['catatan'] ?? $jadwal->catatan,

                'status' => 'SCHEDULED',
                'alasan_tidak_hadir' => null,
                'catatan_konfirmasi' => null,
                'reschedule_approved_by' => null,
                'reschedule_approved_at' => null,
            ]);

            return $jadwal->fresh('pengajuan', 'riwayat');
        });
    }

    /**
     * Menandai proses test dan wawancara telah selesai.
     */
    public function selesaikanSeleksi(int $jadwalId)
    {
        return DB::transaction(function () use ($jadwalId) {

            $jadwal = JadwalSeleksi::whereKey($jadwalId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($jadwal->status !== 'PRESENT') {
                throw ValidationException::withMessages([
                    'status' => 'Seleksi hanya dapat diselesaikan jika peserta sudah hadir.',
                ]);
            }

            $jadwal->update([
                'status' => 'COMPLETED',
            ]);

            return $jadwal->fresh([
                'pengajuan',
                'riwayat',
            ]);
        });
    }

    /**
     * Menampilkan peserta yang memenuhi syarat
     * tetapi belum memiliki jadwal seleksi.
     */
    public function getPesertaBelumDijadwalkan(int $perPage = 10)
    {
        $query = PengajuanPendaftaran::query()
            ->where('status', 'COMPLETED')

            // Peserta wajib sudah memilih jurusan.
            ->whereHas('pilihanJurusan')

            // Peserta belum memiliki jadwal seleksi.
            ->whereDoesntHave('jadwalSeleksi');

        // Pastikan keempat berkas sudah disetujui.
        foreach (self::BERKAS_WAJIB as $jenisBerkas) {
            $query->whereHas('berkasPendaftaran', function ($q) use ($jenisBerkas) {
                $q->where('jenis_berkas', $jenisBerkas)
                    ->where('status_verifikasi', 'ACCEPTED');
            });
        }

        return $query
            ->with([
                'biodata',
                'pilihanJurusan.jurusan',
                'berkasPendaftaran',
            ])
            ->latest()
            ->paginate($perPage);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Services\JadwalSeleksiServices;

use App\Http\Controllers\Controller;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

class JadwalSeleksiController extends Controller
{
    protected JadwalSeleksiServices $jadwalService;

    public function __construct(JadwalSeleksiServices $jadwalService)
    {
        $this->jadwalService = $jadwalService;
    }

    /**
     * Daftar jadwal.
     */
    public function index(Request $request)
    {
        try {
            $data = $this->jadwalService->getDaftarJadwal(
                $request->integer('per_page', 10)
            );

            return response()->json([
                'success' => true,
                'message' => 'Daftar jadwal seleksi berhasil diambil.',
                'data' => $data,
            ]);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil daftar jadwal seleksi.',
            ], 500);
        }
    }

    /**
     * Membuat jadwal pertama.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'pengajuan_id' => [
                'required',
                'integer',
                'exists:pengajuan_pendaftaran,id',
            ],
            'tanggal_seleksi' => [
                'required',
                'date',
                'after_or_equal:today',
            ],
            'jam_test' => [
                'required',
                'date_format:H:i',
            ],
            'jam_wawancara' => [
                'required',
                'date_format:H:i',
            ],
            'catatan' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        // Pastikan admin terautentikasi.
        $adminId = Auth::guard('admin')->id();

        if (!$adminId) {
            return response()->json([
                'success' => false,
                'message' => 'Admin belum terautentikasi.',
            ], 401);
        }

        // Pastikan jam wawancara setelah jam test.
        if (
            strcmp(
                $validated['jam_wawancara'],
                $validated['jam_test']
            ) <= 0
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Jam wawancara harus setelah jam tes.',
            ], 422);
        }

        try {
            $data = $this->jadwalService->buatJadwal(
                $validated,
                $adminId
            );

            return response()->json([
                'success' => true,
                'message' => 'Jadwal seleksi berhasil dibuat dan status pengajuan telah diperbarui menjadi COMPLETED.',
                'data' => $data,
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;

        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat jadwal seleksi.',
            ], 500);
        }
    }

    /**
     * Mencatat kehadiran peserta.
     */
    public function kehadiran(Request $request, int $id)
    {
        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in(['PRESENT', 'ABSENT']),
            ],
            'alasan_tidak_hadir' => [
                'required_if:status,ABSENT',
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        try {
            $data = $this->jadwalService->catatKehadiran(
                $id,
                $validated['status'],
                $validated['alasan_tidak_hadir'] ?? null,
                Auth::guard('admin')->id()
            );

            return response()->json([
                'success' => true,
                'message' => 'Kehadiran peserta berhasil dicatat.',
                'data' => $data,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mencatat kehadiran peserta.',
            ], 500);
        }
    }

    /**
     * Persetujuan penjadwalan ulang.
     */
    public function setujuiPenjadwalanUlang(Request $request, int $id)
    {
        $validated = $request->validate([
            'catatan_konfirmasi' => [
                'required',
                'string',
                'max:2000',
            ],
        ]);

        try {
            $data = $this->jadwalService->setujuiPenjadwalanUlang(
                $id,
                $validated['catatan_konfirmasi'],
                Auth::guard('admin')->id()
            );

            return response()->json([
                'success' => true,
                'message' => 'Penjadwalan ulang berhasil disetujui.',
                'data' => $data,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyetujui penjadwalan ulang.',
            ], 500);
        }
    }

    /**
     * Mengatur jadwal pengganti.
     */
    public function update(Request $request, int $id)
    {
        $validated = $request->validate([
            'tanggal_seleksi' => [
                'required',
                'date',
                'after_or_equal:today',
            ],
            'jam_test' => ['required', 'date_format:H:i'],
            'jam_wawancara' => ['required', 'date_format:H:i'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($validated['jam_wawancara'] <= $validated['jam_test']) {
            return response()->json([
                'success' => false,
                'message' => 'Jam wawancara harus setelah jam test.',
            ], 422);
        }

        try {
            $data = $this->jadwalService->ubahJadwal(
                $id,
                $validated,
                Auth::guard('admin')->id()
            );

            return response()->json([
                'success' => true,
                'message' => 'Jadwal ulang berhasil disimpan.',
                'data' => $data,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengubah jadwal seleksi.',
            ], 500);
        }
    }

    /**
     * Menandai seleksi selesai.
     */
    public function selesai(int $id)
    {
        try {
            $data = $this->jadwalService->selesaikanSeleksi($id);

            return response()->json([
                'success' => true,
                'message' => 'Test dan wawancara berhasil ditandai selesai.',
                'data' => $data,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyelesaikan seleksi.',
            ], 500);
        }
    }

    /**
     * Menampilkan peserta yang memenuhi syarat
     * tetapi belum memiliki jadwal seleksi.
     */
    public function pesertaBelumDijadwalkan(): JsonResponse
    {
        try {
            $data = $this->jadwalService->getPesertaBelumDijadwalkan();

            return response()->json([
                'success' => true,
                'message' => 'Daftar peserta yang belum dijadwalkan berhasil diambil.',
                'data' => $data,
            ], 200);

        } catch (\Throwable $e) {
            Log::error('Gagal mengambil peserta belum dijadwalkan: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil daftar peserta.',
            ], 500);
        }
    }
}

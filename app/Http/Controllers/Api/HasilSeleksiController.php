<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\HasilSeleksiServices;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
use Throwable;

class HasilSeleksiController extends Controller
{
    protected HasilSeleksiServices $hasilSeleksiServices;

    public function __construct(HasilSeleksiServices $hasilSeleksiServices)
    {
        $this->hasilSeleksiServices = $hasilSeleksiServices;
    }

    /**
     * Daftar hasil seleksi.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->integer('per_page', 10);

            $data = $this->hasilSeleksiServices->getDaftarHasilSeleksi(
                max(1, min($perPage, 100))
            );

            return response()->json([
                'success' => true,
                'message' => 'Daftar hasil seleksi berhasil diambil.',
                'data' => $data,
            ]);
        } catch (Throwable $e) {
            Log::error('Gagal mengambil daftar hasil seleksi: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil hasil seleksi.',
            ], 500);
        }
    }

    /**
     * Detail hasil seleksi peserta.
     */
    public function show(int $id): JsonResponse
    {
        try {
            $data = $this->hasilSeleksiServices->getDetailHasilSeleksi($id);

            return response()->json([
                'success' => true,
                'message' => 'Detail hasil seleksi berhasil diambil.',
                'data' => $data,
            ]);
        } catch (Throwable $e) {
            Log::error('Gagal mengambil detail hasil seleksi: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil detail hasil seleksi.',
            ], 500);
        }
    }

    /**
     * Penetapan hasil seleksi oleh admin.
     */
    public function tetapkan(Request $request, int $id): JsonResponse
    {
        try {
            $validated = $request->validate([
                'keputusan' => ['required', 'in:DITERIMA,DITOLAK'],
                'jurusan_diterima_id' => [
                    'nullable',
                    'integer',
                    'required_if:keputusan,DITERIMA',
                ],
                'persetujuan_pilihan_kedua' => [
                    'nullable',
                    'string',
                    'max:2000',
                ],
            ]);

            $adminId = auth('admin')->id();

            $data = $this->hasilSeleksiServices->tetapkanHasilSeleksi(
                $id,
                $validated['keputusan'],
                $validated['jurusan_diterima_id'] ?? null,
                $validated['persetujuan_pilihan_kedua'] ?? null,
                $adminId
            );

            return response()->json([
                'success' => true,
                'message' => 'Hasil seleksi berhasil ditetapkan.',
                'data' => $data,
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
            ], 422);
        } catch (Throwable $e) {
            Log::error('Gagal menetapkan hasil seleksi: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menetapkan hasil seleksi.',
            ], 500);
        }
    }
}

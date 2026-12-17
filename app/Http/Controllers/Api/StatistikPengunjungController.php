<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AppServices\StatistikPengunjungServices;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StatistikPengunjungController extends Controller
{
    public function __construct(
        protected StatistikPengunjungServices $statistikServices
    ) {}

    /**
     * Mencatat kunjungan website.
     */
    public function catatKunjungan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'visitor_id' => ['required', 'uuid'],
            'page_path' => ['nullable', 'string', 'max:255'],
        ]);

        $this->statistikServices->catatKunjungan(
            $validated['visitor_id'],
            $validated['page_path'] ?? null
        );

        return response()->json([
            'success' => true,
            'message' => 'Kunjungan berhasil dicatat.',
        ]);
    }

    /**
     * Mengambil statistik pengunjung.
     */
    public function statistik(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Statistik pengunjung berhasil diambil.',
            'data' => $this->statistikServices->getStatistik(),
        ]);
    }
}

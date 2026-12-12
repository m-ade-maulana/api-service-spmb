<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PengajuanPendaftaran;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

use App\Services\DashboardServices;

class DashboardController extends Controller
{
    protected DashboardServices $dashboardServices;

    public function __construct(DashboardServices $dashboardServices) {

        $this->dashboardServices = $dashboardServices;

    }

    public function pendaftarTerbaru(): JsonResponse {
        $data = $this->dashboardServices->getPendaftarTerbaru();

        return response()->json([
            'success' => true,
            'message' => 'Data pendaftar terbaru berhasil diambil.',
            'data' => $data
        ]);
    }

    public function statistik(): JsonResponse {

        $statistik = $this->dashboardServices->getStatistikPendaftaran();

        return response()->json([
            'success' => true,
            'message' => 'Statistik pengajuan berhasil diambil.',
            'data' => $statistik
        ]);
    }
}

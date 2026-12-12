<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

use App\Models\Sekolah;

class SekolahController extends Controller
{
    public function kabupaten() {
        try {
            //code...
            $data = Sekolah::query()
                ->whereNotNull('kabupaten')
                ->where('kabupaten', '!=', '')
                ->distinct()
                ->orderBy('kabupaten')
                ->pluck('kabupaten');

            return response()->json([
                'success' => true,
                'data' => $data
            ], 200);
        } catch (\Exception $e) {
            Log::error('Gagal mengambil daftar kabupaten', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'status' => 'database_error',
                'message' => 'Database sedang tidak tersedia. Silakan coba kembali.'
            ], 503);
        }
    }

    public function sekolah(Request $request) {
        $validated = $request->validate([
            'kabupaten' => ['required', 'string', 'max:150'],
            'kecamatan' => ['nullable', 'string', 'max:150'],
            'search' => ['nullable', 'string', 'max:150'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max: 100'],
        ]);

        $query = Sekolah::query()
            ->select([
                'id',
                'npsn',
                'nama_sekolah',
                'bentuk',
                'status',
                'kabupaten',
                'kecamatan',
            ])
            ->where('kabupaten', $validated['kabupaten']);

        if (!empty($validated['kecamatan'])) {
            $query->where('kecamatan', $validated['kecamatan']);
        }

        if (!empty($validated['search'])) {
            $search = $validated['search'];

            $query->where(function ($q) use ($search) {
                $q->where('nama_sekolah', 'like', "%{$search}%")
                    ->orWhere('npsn', 'like', "%{$search}%");
            });
        }

        $sekolah = $query
            ->orderBy('nama_sekolah')
            ->paginate($validated['per_page'] ?? 20);

        return response()->json([
            'success' => true,
            'data' => $sekolah,
        ]);
    }

    public function getSekolahAll() {
        $query = Sekolah::query()
            ->select([
                'id',
                'npsn',
                'nama_sekolah',
                'bentuk',
                'status',
                'kabupaten',
                'kecamatan',
            ]);

        $sekolah = $query
            ->orderBy('nama_sekolah')
            ->paginate($validated['per_page'] ?? 20);

        return response()->json([
            'success' => true,
            'data' => $sekolah,
        ]);
    }

    public function show($id) {
        try {
            $sekolah = Sekolah::select(['id', 'npsn', 'nama_sekolah', 'bentuk', 'status', 'kabupaten', 'kecamatan'])
                ->where('id', $id)
                ->orWhere('npsn', $id)
                ->first();

            if (!$sekolah) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sekolah tidak ditemukan.'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $sekolah
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat detail sekolah.'
            ], 500);
        }
    }
}

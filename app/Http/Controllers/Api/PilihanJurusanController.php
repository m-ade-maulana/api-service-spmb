<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Services\PilihanJurusanServices;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Exception;

class PilihanJurusanController extends Controller
{
    protected PilihanJurusanServices $services;

    public function __construct(PilihanJurusanServices $services)
    {
        $this->services = $services;
    }

    public function index()
    {
        try {
            $jurusan = $this->services->getDaftarJurusan();

            return response()->json([
                'status' => 'success',
                'message' => 'Daftar jurusan berhasil diambil.',
                'data' => $jurusan,
            ], 200);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengambil daftar jurusan.',
            ], 500);
        }
    }

    public function show(Request $request)
    {
        try {
            $pilihan = $this->services->getPilihan(
                $request->user()
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Pilihan jurusan berhasil diambil.',
                'data' => $pilihan,
            ], 200);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], $e->getCode() === 404 ? 404 : 500);
        }
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'pilihan_1' => [
                'required',
                'integer',
                'different:pilihan_2',
            ],
            'pilihan_2' => [
                'required',
                'integer',
                'different:pilihan_1',
            ],
        ], [
            'pilihan_1.required' => 'Pilihan jurusan pertama wajib diisi.',
            'pilihan_2.required' => 'Pilihan jurusan kedua wajib diisi.',
            'pilihan_1.different' => 'Pilihan jurusan pertama dan kedua tidak boleh sama.',
            'pilihan_2.different' => 'Pilihan jurusan kedua dan pertama tidak boleh sama.',
        ]);

        try {
            $pilihan = $this->services->simpanPilihan(
                $request->user(),
                (int) $validated['pilihan_1'],
                (int) $validated['pilihan_2']
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Pilihan jurusan berhasil disimpan.',
                'data' => $pilihan,
            ], 200);

        } catch (ValidationException $e) {
            throw $e;

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], $e->getCode() === 404 ? 404 : 500);
        }
    }
}

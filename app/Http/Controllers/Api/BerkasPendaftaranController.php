<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\BerkasPendaftaranServices;
use Illuminate\Http\Request;
use Exception;

class BerkasPendaftaranController extends Controller
{
    protected BerkasPendaftaranServices $berkasServices;

    public function __construct(BerkasPendaftaranServices $berkasServices) {
        $this->berkasServices = $berkasServices;
    }

    public function index(Request $request)
    {
        try {
            $berkas = $this->berkasServices->getDaftarBerkas(
                $request->user()
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Daftar berkas berhasil diambil.',
                'data' => $berkas,
            ], 200);

        } catch (Exception $e) {
            $statusCode = in_array($e->getCode(), [403, 404, 500])
                ? $e->getCode()
                : 500;

            return response()->json([
                'status' => 'failed',
                'message' => $e->getMessage(),
            ], $statusCode);
        }
    }

    /**
     * Upload berkas pendaftaran.
     */
    public function upload(Request $request)
    {
        // Validasi input.
        $validated = $request->validate([
            'jenis_berkas' => [
                'required',
                'string',
                'in:ktp_orang_tua,kartu_keluarga,akta_kelahiran,foto_diri',
            ],

            'file' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:2048',
            ],
        ], [
            'jenis_berkas.required' => 'Jenis berkas wajib dipilih.',
            'jenis_berkas.in' => 'Jenis berkas tidak valid.',
            'file.required' => 'File wajib diunggah.',
            'file.mimes' => 'Format file harus PDF, JPG, JPEG, atau PNG.',
            'file.max' => 'Ukuran file maksimal 2 MB.',
        ]);

        try {
            // User diperoleh dari middleware auth:sanctum.
            $user = $request->user();

            $berkas = $this->berkasServices->upload(
                $user,
                $validated['jenis_berkas'],
                $validated['file']
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Berkas berhasil diunggah.',
                'data' => [
                    'id' => $berkas->id,
                    'jenis_berkas' => $berkas->jenis_berkas,
                    'nama_file_asli' => $berkas->nama_file_asli,
                    'mime_type' => $berkas->mime_type,
                    'ukuran_file' => $berkas->ukuran_file,
                    'status_verifikasi' => $berkas->status_verifikasi,
                ],
            ], 200);

        } catch (Exception $e) {
            $statusCode = in_array($e->getCode(), [404, 500])
                ? $e->getCode()
                : 500;

            return response()->json([
                'status' => 'failed',
                'message' => $e->getMessage(),
            ], $statusCode);
        }
    }

    /**
     * Daftar pengajuan untuk verifikasi berkas oleh admin.
     */
    public function daftarVerifikasiAdmin() {
        try {

            $data = $this->berkasServices->getDaftarVerifikasiBerkas();

            return response()->json([
                'status' => 'success',
                'message' => 'Daftar verifikasi berkas berhasil diambil.',
                'data' => $data->items(),
                'pagination' => [
                    'current_page' => $data->currentPage(),
                    'last_page' => $data->lastPage(),
                    'per_page' => $data->perPage(),
                    'total' => $data->total(),
                ],
            ], 200);

        } catch (Exception $e) {

            return response()->json([
                'status' => 'failed',
                'message' => 'Gagal mengambil daftar verifikasi berkas.',
            ], 500);
        }
    }

    /**
     * Preview dokumen oleh admin.
     */
    public function previewAdmin($id)
    {
        try {
            return $this->berkasServices->previewBerkasAdmin(
                (int) $id
            );

        } catch (Exception $e) {

            $statusCode = in_array($e->getCode(), [404, 415])
                ? $e->getCode()
                : 500;

            return response()->json([
                'status' => 'failed',
                'message' => $e->getMessage(),
            ], $statusCode);
        }
    }

    public function verifikasiAdmin(Request $request, int $id)
    {
        $validated = $request->validate([
            'status_verifikasi' => [
                'required',
                'string',
                'in:ACCEPTED,REJECTED',
            ],
            'catatan_verifikasi' => [
                'nullable',
                'string',
                'max:1000',
                'required_if:status_verifikasi,REJECTED',
            ],
        ], [
            'status_verifikasi.required' => 'Status verifikasi wajib dipilih.',
            'status_verifikasi.in' => 'Status verifikasi tidak valid.',
            'catatan_verifikasi.required_if' => 'Catatan penolakan wajib diisi.',
            'catatan_verifikasi.max' => 'Catatan maksimal 1000 karakter.',
        ]);

        try {
            $admin = $request->user('admin');

            $berkas = $this->berkasServices->verifikasiBerkasAdmin(
                $id,
                $admin->id,
                $validated['status_verifikasi'],
                $validated['catatan_verifikasi'] ?? null
            );

            return response()->json([
                'status' => 'success',
                'message' => $validated['status_verifikasi'] === 'ACCEPTED'
                    ? 'Berkas berhasil diterima.'
                    : 'Berkas berhasil ditolak.',
                'data' => [
                    'id' => $berkas->id,
                    'jenis_berkas' => $berkas->jenis_berkas,
                    'status_verifikasi' => $berkas->status_verifikasi,
                    'catatan_verifikasi' => $berkas->catatan_verifikasi,
                    'verified_at' => $berkas->verified_at,
                    'verified_by' => $berkas->verified_by,
                ],
            ], 200);

        } catch (Exception $e) {
            $statusCode = in_array($e->getCode(), [404, 422], true)
                ? $e->getCode()
                : 500;

            return response()->json([
                'status' => 'failed',
                'message' => $e->getMessage(),
            ], $statusCode);
        }
    }
}

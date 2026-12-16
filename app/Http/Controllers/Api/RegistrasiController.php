<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PengajuanPendaftaran;
use App\Services\RegistrasiServices;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class RegistrasiController extends Controller
{
    public function check_nik(Request $request) {
        $validator = Validator::make($request->all(), [
            'nik' => 'required|numeric|digits:16'
        ], [
            'nik.required' => 'Nik Wajib diisi',
            'nik.numeric' => 'Nik harus berupa angka',
            'nik.digits' => 'Nik harus 16 digit angka'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first('nik'),
                'is_used' => false
            ], 422);
        }

        $nik = $request->input('nik');

        $nik_exists = PengajuanPendaftaran::where('nik', $nik)->exists();

        if ($nik_exists) {
            return response()->json([
                'success' => false,
                'is_used' => true,
                'message' => 'Maaf, nomor NIK ini sudah terdaftar dalam sistem.'
            ]);
        } else {
            return response()->json([
                'success' => true,
                'is_used' => false,
                'message' => 'NIK tersedia.'
            ]);
        }
    }

    public function store(Request $request, RegistrasiServices $registrasiServices): JsonResponse {

        $validator = Validator::make($request->all(), [
            'client_submission_id' => [
                'required',
                'uuid',
            ],

            'biodata' => ['required', 'array'],
            'biodata.namaLengkap' => ['required', 'string', 'max:150'],
            'biodata.nik' => ['required', 'digits:16', Rule::unique('pengajuan_pendaftaran', 'nik')],
            'biodata.kk' => ['required', 'digits:16'],
            'biodata.jenisKelamin' => ['required', Rule::in(['L', 'P'])],
            'biodata.tanggalLahir' => ['required', 'date'],
            'biodata.tempatLahir' => ['required', 'string', 'max:100'],
            'biodata.agama' => ['required', 'string', 'max:50'],
            'biodata.nomorTelepon' => ['nullable', 'string', 'max:20'],
            'biodata.provinsi' => ['required', 'string', 'max:100'],
            'biodata.kabupatenKota' => ['required', 'string', 'max:100'],
            'biodata.kecamatan' => ['required', 'string', 'max:100'],
            'biodata.kelurahan' => ['required', 'string', 'max:100'],
            'biodata.alamat' => ['required', 'string'],
            'biodata.nisn' => ['nullable', 'digits:10'],
            'biodata.kabupatenSekolah' => ['required', 'string', 'max:100'],
            'biodata.asalSekolah' => ['nullable', 'array'],
            'biodata.asalSekolah.id' => [
                'nullable',
                'integer',
                Rule::exists('sekolah', 'id'),
            ],

            'data_orang_tua' => ['required', 'array'],
            'data_periodik' => ['required', 'array'],
            'nilai_raport' => ['required', 'array'],
        ]);

        $validator->after(function ($validator) use ($request) {
            $sekolah = $request->input('biodata.asalSekolah');

            if (
                is_array($sekolah) &&
                !empty($sekolah) &&
                empty($sekolah['id'])
            ) {
                $validator->errors()->add(
                    'biodata.asalSekolah.id',
                    'Pilihan sekolah tidak memiliki ID yang valid.'
                );
            }
        });

        $validated = $validator->validate();

        $idSekolah = data_get($validated, 'biodata.asalSekolah.id');

        if ($idSekolah !== null) {
            Log::debug('PEMERIKSAAN ASAL SEKOLAH', [
                'id_sekolah' => $idSekolah,
                'tipe_id' => gettype($idSekolah),
                'database' => DB::connection()->getDatabaseName(),
                'sekolah_exists' => DB::table('sekolah')
                    ->where('id', $idSekolah)
                    ->exists(),
            ]);
        }

        // Pastikan NIK belum digunakan oleh pengajuan lain.
        // Retry dengan ID yang sama diperbolehkan.
        $existing = \App\Models\PengajuanPendaftaran::where(
            'client_submission_id',
            $validated['client_submission_id']
        )->first();

        if (!$existing && \App\Models\PengajuanPendaftaran::where('nik', $validated['biodata']['nik'] )->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'NIK sudah terdaftar dalam pengajuan.',
            ], 409);
        }

        $pengajuan = $registrasiServices->insertPengajuan($validated);

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan berhasil diterima.',
            'data' => [
                'nomor_tracking' => $pengajuan->nomor_tracking,
                'status' => $pengajuan->status,
            ],
        ], 200);
    }
}

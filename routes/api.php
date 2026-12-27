<?php

// Admin Controller
use App\Http\Controllers\Api\RegistrasiController;
use App\Http\Controllers\Api\SekolahController;
use App\Http\Controllers\Api\AdminAuthController;
use App\Http\Controllers\Api\BerkasPendaftaranController;
use App\Http\Controllers\Api\ClientAuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\VerifikasiController;
use App\Http\Controllers\Api\JadwalSeleksiController;
use App\Http\Controllers\Api\WhatsappController;
use App\Http\Controllers\Api\StatistikPengunjungController;
use App\Http\Controllers\Api\HasilSeleksiController;

// User Controller
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PilihanJurusanController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

use Illuminate\Http\Request;

// Request Registrasi dan Login
// Route::post('/registrasi', [AuthController::class, 'register']);
Route::prefix('user')->group(function () {
    Route::post('/login', [AuthController:: class, 'login']);
});

// Get Verifikasi Email
// Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verify'])->name('verification.verify');

// Resend Email Verification
// Route::post('/email/resend', [AuthController::class, 'resendVerification']);

// Request kirim email reset password
// Route::post('/request-password', [AuthController::class, 'forgotPassword']);

// Request buat password baru
// Route::post('/reset-password', [AuthController::class, 'resetPassword']);

// ==========================================
// AUTENTIKASI ADMIN                        |
// ==========================================
Route::prefix('admin')->group(function () {
    // Login admin (tidak memerlukan autentikasi)
    Route::post('/login', [AdminAuthController::class, 'login']);

    // Endpoint yang hanya bisa diakses admin yang sudah login
    Route::middleware('auth:admin')->group(function () {

        // Profil admin yang sedang login
        Route::get('/me', [AdminAuthController::class, 'me']);

        // Logout admin
        Route::post('/logout', [AdminAuthController::class, 'logout']);

        // Dashboard admin
        Route::prefix('dashboard')->group(function () {
            Route::get('/statistik', [DashboardController::class, 'statistik']);
            Route::get('/pendaftar-terbaru', [DashboardController::class, 'pendaftarTerbaru']);
        });

        // Route untuk menu verifikasi
        Route::prefix('verifikasi')->group(function () {
            // Menu Pengajuan Akun
            Route::get('/akun', [VerifikasiController::class, 'pengajuanAkun']);
            // Verifikasi pendaftar dan berikan akun pendaftar
            Route::patch('/{tracking}/accepted_account', [VerifikasiController::class, 'terimaPengajuan']);
            // Kirim akun pendaftar
            Route::post('/{tracking}/send-account',[VerifikasiController::class, 'sendAccount']);
            // Tolak pengajuan akun
            Route::patch('/{tracking}/reject_account', [VerifikasiController::class, 'tolakPengajuan']);
            // Route Verifikasi berkas disini
            Route::get('/berkas', [BerkasPendaftaranController::class, 'daftarVerifikasiAdmin']);
            // Preview dokumen pendaftar
            Route::get('/berkas/{id}/preview', [BerkasPendaftaranController::class, 'previewAdmin']);
            Route::patch('/berkas/{id}/verifikasi', [BerkasPendaftaranController::class, 'verifikasiAdmin']);
        });

        // Jadwal Seleksi
        Route::prefix('seleksi')->group(function () {
            Route::get('/jadwal', [JadwalSeleksiController::class, 'index']);
            Route::post('/jadwal', [JadwalSeleksiController::class, 'store']);
            Route::patch('/jadwal/{id}/kehadiran', [JadwalSeleksiController::class, 'kehadiran']);
            Route::patch('/jadwal/{id}/setujui-ulang', [JadwalSeleksiController::class, 'setujuiPenjadwalanUlang']);
            Route::patch('/jadwal/{id}/ubah', [JadwalSeleksiController::class, 'update']);
            Route::patch('/jadwal/{id}/selesai', [JadwalSeleksiController::class, 'selesai']);
            Route::get('/peserta-belum-dijadwalkan', [JadwalSeleksiController::class, 'pesertaBelumDijadwalkan']);
            Route::get('/hasil', [HasilSeleksiController::class, 'index']);
            Route::get('/hasil/ {id}', [HasilSeleksiController::class, 'show']);
            Route::patch('/hasil/{id}/tetapkan', [HasilSeleksiController::class, 'tetapkan']);

        });

        // Whatsapp service
        Route::prefix('whatsapp')->group(function () {
            Route::post('/connect', [WhatsAppController::class, 'connect']);
            Route::get('/status', [WhatsAppController::class, 'status']);
            Route::get('/qr', [WhatsAppController::class, 'qr']);
            Route::post('/disconnect', [WhatsAppController::class, 'disconnect']);
            Route::get('/logs', [WhatsAppController::class, 'logs']);
        });
    });
});

// ==========================================
// AUTENTIKASI Client                        |
// ==========================================
Route::prefix('client')->group(function () {
    // Login tidak membutuhkan autentikasi
    Route::post('/login', [ClientAuthController::class, 'login']);

        // Route yang membutuhkan token Sanctum
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/berkas', [BerkasPendaftaranController::class, 'index']); // Get File
        Route::post('/berkas', [BerkasPendaftaranController::class, 'upload']); // Upload File
        Route::get('/jurusan', [PilihanJurusanController::class, 'index']);
        Route::get('/pilihan-jurusan', [PilihanJurusanController::class, 'show']);
        Route::post('/pilihan-jurusan', [PilihanJurusanController::class, 'store']);
        // Route::get('/me', [ClientAuthController::class, 'me']);
        Route::post('/logout', [ClientAuthController::class, 'logout']);

    });
});

// Endpoint login dan email terverifikasi
Route::middleware(['auth:sanctum', 'verified'])->group(function () {
    // Test endpoint
    Route::post('/spmb/pendaftaran', function () {
        return response()->json([
            'status' => 'success',
            'message' => 'Selamat! Anda berhasil mengakses formulir pendaftaran SPMB.'
        ]);
    });

    // Endpoint melihat profil user aktif
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
});

// Get data sekolah jenjang SMP & MTS
Route::prefix('sekolah')->group(function () {
    Route::get('/kabupaten', [SekolahController::class, 'kabupaten']);
    Route::get('/{id}', [SekolahController::class, 'show']);
    Route::get('/', [SekolahController::class, 'sekolah']);
});

// Wilayah API Route
Route::get('/wilayah/{level}/{kode?}', function($level, $kode = null) {
    $endpoints = [
        'provinsi' => 'provinces.json',
        'kabupaten' => 'regencies',
        'kecamatan' => 'districts',
        'kelurahan' => 'villages',
    ];

    abort_unless(isset($endpoints[$level]), 404);

    if ($level === 'provinsi') {
        $path = $endpoints[$level];
    } else {
        abort_unless(
            is_string($kode) &&
            preg_match('/^[0-9.]+$/', $kode),
            400
        );

        $path = $endpoints[$level] . '/' . $kode . '.json';
    }

    $response = Http::timeout(10)
        ->get("https://wilayah.id/api/{$path}");

    if (!$response->successful()) {
        return response()->json([
            'message' => 'Gagal mengambil data wilayah'
        ], 502);
    }

    return response()->json($response->json());
});

// Api cek ketersedian nik sebelum mendaftar
Route::post('/check-nik', [RegistrasiController::class, 'check_nik']);
Route::get('/check-pendaftaran/check-status', [VerifikasiController::class, 'checkPengajuan']);

// API Route POST data registrasi biodata, orang tua, data periodik, nilai raport dan upload berkas
Route::post('/pendaftaran', [RegistrasiController::class, 'store']);

// Endpoint healt check server
Route::get('/health', function() {
    try {
        // Memastikan database dapat diakses
        DB::select('SELECT 1');

        return response()->json([
            'success' => true,
            'status' => 'ok',
            'message' => 'Server On'
        ]);
    } catch (\Throwable $th) {
        return response()->json([
            'success' => false,
            'status' => 'server_error',
            'message' => 'Server Off'
        ], 503);
    }
});

// Ambil data statistik untuk landing page
Route::get('statistik-pendaftar', [DashboardController::class, 'statistik']);

// Statistik pengunjung website
Route::prefix('statistik-pengunjung')->group(function () {
    Route::post('/kunjungan', [StatistikPengunjungController::class,'catatKunjungan'])->middleware('throttle:60,1');
    Route::get('/', [StatistikPengunjungController::class,'statistik']);
});

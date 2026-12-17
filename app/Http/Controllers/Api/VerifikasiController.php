<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\VerifikasiServices;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

use App\Models\User;
use App\Models\PengajuanPendaftaran;
use Illuminate\Contracts\Encryption\DecryptException;

class VerifikasiController extends Controller
{
    protected VerifikasiServices $verifikasiServices;

    public function __construct(VerifikasiServices $verifikasiServices) {
        $this->verifikasiServices = $verifikasiServices;
    }

    public function pengajuanAkun(): JsonResponse {
        $data = $this->verifikasiServices->getPengajuanAkun();

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil data.',
            'data' => $data
        ]);
    }

    public function checkPengajuan(Request $request): JsonResponse {
        try {
            $tracking = $request->query('tracking');

            if (!$tracking) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nomor tracking wajib diisi.',
                    'data' => null
                ], 422);
            }
            $data = $this->verifikasiServices->checkPengajuanAkun($tracking);

            // Jika tidak ditemukan kembalikan response dengan data null
            if (!$data) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data pengajuan tidak ditemukan',
                    'data' => null
                ], 404);
            }

            // Jika ada kembalikan response dengan isi data
            return response()->json([
                'success' => true,
                'message' => 'Berhasil mengambil data.',
                'data' => $data
            ], 200);
        } catch (\Throwable $th) {
            Log::error('Gagal memeriksa status pengajuan: ' . $th->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan pada server.',
                'data' => null
            ], 500);
        }

    }

    public function terimaPengajuan(string $tracking): JsonResponse {
        try {
            $adminId = auth('admin')->id();

            if (!$adminId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Admin belum terautentikasi.',
                ], 401);
            }

            $pengajuan = $this->verifikasiServices
                ->terimaPengajuanAkun($tracking, $adminId);

            return response()->json([
                'success' => true,
                'message' => 'Pengajuan berhasil diverifikasi dan akun user berhasil dibuat.',
                'data' => $pengajuan,
            ], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Data pengajuan tidak ditemukan.',
            ], 404);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
            ], 422);

        } catch (\Throwable $e) {
            Log::error('Gagal memverifikasi pengajuan: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memverifikasi pengajuan.',
            ], 500);
        }
    }

    public function sendAccount(string $tracking): JsonResponse
    {
        try {
            // 1. Cari pengajuan beserta relasinya
            $pengajuan = PengajuanPendaftaran::with([
                'user',
                'biodata',
            ])
                ->where('nomor_tracking', $tracking)
                ->first();

            if (!$pengajuan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pengajuan tidak ditemukan.',
                ], 404);
            }

            // 2. Pastikan pengajuan sudah diverifikasi
            if ($pengajuan->status !== 'VERIFIED' || !$pengajuan->user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pengajuan belum diverifikasi atau akun belum tersedia.',
                ], 422);
            }

            // 3. Periksa apakah akun sudah pernah dikirim
            $testMode = (bool) config('services.whatsapp.test_mode');

            if (!$testMode && $pengajuan->account_sent_at) {
                return response()->json([
                    'success' => false,
                    'message' => 'Informasi akun sudah pernah dikirim.',
                    'data' => [
                        'account_sent_at' => $pengajuan->account_sent_at,
                    ],
                ], 409);
            }

            $user = $pengajuan->user;
            $biodata = $pengajuan->biodata;

            // 4. Ambil password awal
            try {
                $initialPassword = $user->initial_password;
            } catch (DecryptException $e) {
                Log::error('Gagal mendekripsi password awal.', [
                    'tracking' => $tracking,
                    'user_id' => $user->id,
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Password awal tidak dapat dibaca. Data enkripsi perlu diperiksa.',
                ], 422);
            }

            if (!$initialPassword) {
                return response()->json([
                    'success' => false,
                    'message' => 'Password awal tidak tersedia. Akun perlu diproses ulang.',
                ], 422);
            }

            // 5. Tentukan nomor tujuan
            if ($testMode) {
                $phone = config('services.whatsapp.test_number');

                if (!$phone) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Nomor WhatsApp pengujian belum dikonfigurasi.',
                    ], 500);
                }
            } else {
                $phone = $biodata?->nomor_telepon;

                if (!$phone) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Nomor telepon calon siswa tidak tersedia.',
                    ], 422);
                }
            }

            // 6. Susun pesan WhatsApp
            $message = "Assalamu'alaikum.\n\n";
            $message .= "Selamat! Pengajuan pendaftaran SPMB Anda telah diverifikasi.\n\n";
            $message .= "Berikut informasi akun Anda:\n\n";
            $message .= "Nama: {$user->name}\n";
            $message .= "Username: {$user->username}\n";
            $message .= "Password: {$initialPassword}\n\n";
            $message .= "Silakan gunakan informasi tersebut untuk login ke portal SPMB.\n\n";
            $message .= "Nomor Tracking: {$pengajuan->nomor_tracking}\n\n";
            $message .= "Terima kasih.";

            // 7. Periksa konfigurasi Gateway
            $gatewayUrl = config('services.whatsapp.url');
            $gatewayToken = config('services.whatsapp.token');

            if (!$gatewayUrl || !$gatewayToken) {
                Log::error('Konfigurasi WhatsApp Gateway belum lengkap.');

                return response()->json([
                    'success' => false,
                    'message' => 'Konfigurasi WhatsApp Gateway belum lengkap.',
                ], 500);
            }

            // 8. Catat informasi debug tanpa mencatat password
            Log::info('Mengirim pesan WhatsApp.', [
                'tracking' => $tracking,
                'phone_type' => gettype($phone),
                'phone_length' => strlen((string) $phone),
                'message_type' => gettype($message),
                'message_length' => strlen($message),
                'gateway_url' => $gatewayUrl,
                'test_mode' => $testMode,
            ]);

            // 9. Kirim ke Node.js WhatsApp Gateway
            $gatewayResponse = Http::withHeaders([
                'x-api-token' => $gatewayToken,
            ])
                ->timeout(20)
                ->post(
                    rtrim($gatewayUrl, '/') . '/send-message',
                    [
                        'phone' => (string) $phone,
                        'message' => $message,
                    ]
                );

            // 10. Periksa respons Gateway
            if (!$gatewayResponse->successful()) {
                Log::error('WhatsApp Gateway gagal mengirim pesan.', [
                    'tracking' => $tracking,
                    'http_status' => $gatewayResponse->status(),
                    'gateway_message' => $gatewayResponse->json('message'),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => $gatewayResponse->json('message')
                        ?? 'WhatsApp Gateway gagal mengirim pesan.',
                ], $gatewayResponse->status());
            }

            // 11. Simpan waktu pengiriman resmi
            // Pengiriman mode pengujian tidak mengubah account_sent_at
            if (!$testMode) {
                $pengajuan->account_sent_at = now();
                $pengajuan->save();
            }

            // 12. Respons berhasil
            return response()->json([
                'success' => true,
                'message' => $testMode
                    ? 'Pesan pengujian berhasil dikirim ke nomor WhatsApp admin.'
                    : 'Informasi akun berhasil dikirim ke calon siswa.',
                'data' => [
                    'account_sent_at' => $pengajuan->account_sent_at,
                    'recipient' => $gatewayResponse->json('data.recipient'),
                    'test_mode' => $testMode,
                ],
            ]);

        } catch (ConnectionException $e) {
            Log::error('WhatsApp Gateway tidak dapat dihubungi.', [
                'tracking' => $tracking,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'WhatsApp Gateway tidak dapat dihubungi.',
            ], 503);

        } catch (\Throwable $e) {
            // Jangan mencatat password atau isi pesan ke log
            Log::error('Gagal mengirim informasi akun WhatsApp.', [
                'tracking' => $tracking,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengirim informasi akun.',
            ], 500);
        }
    }

    public function tolakPengajuan(
        Request $request,
        string $tracking,
        VerifikasiServices $verifikasiServices
    ) {
        $validated = $request->validate([
            'catatan_penolakan' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $adminId = auth('admin')->id();

        if (!$adminId) {
            throw ValidationException::withMessages([
                'admin' => 'Sesi administrator tidak valid.',
            ]);
        }

        $pengajuan = $verifikasiServices->tolakPengajuanAkun(
            $tracking,
            $validated['catatan_penolakan'],
            $adminId
        );

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan berhasil ditolak.',
            'data' => $pengajuan,
        ]);
    }

}

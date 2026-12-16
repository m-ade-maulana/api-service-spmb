<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;

class WhatsappController extends Controller
{
    // Fungsi menghubungkan laravel dengan gateway whatsapp
    public function gateway() {
        return Http::withHeaders([
            'x-api-token' => config('services.whatsapp.token'),
        ])->baseUrl(
            rtrim(config('services.whatsapp.url'), '/')
        )->timeout(15);
    }

    public function connect() {
        try {
            $response = $this->gateway()->post('/connect');

            return response()->json(
                $response->json(),
                $response->status()
            );
        } catch (ConnectionException $e) {
            Log::error('WhatsApp Gateway tidak dapat dihubungi.', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'WhatsApp Gateway tidak dapat dihubungi.',
            ], 503);
        }
    }

    public function status(): JsonResponse
    {
        try {
            $response = $this->gateway()->get('/status');

            Log::info('WhatsApp Gateway Status Response', [
                'http_status' => $response->status(),
                'response_body' => $response->body(),
                'gateway_url' => config('services.whatsapp.url'),
            ]);

            return response()->json(
                $response->json(),
                $response->status()
            );

        } catch (ConnectionException $e) {
            Log::error('WhatsApp Gateway tidak dapat dihubungi.', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'WhatsApp Gateway tidak dapat dihubungi.',
            ], 503);
        }
    }

    public function qr() {
        try {
            $response = $this->gateway()->get('/qr');

            return response()->json(
                $response->json(),
                $response->status()
            );

        } catch (ConnectionException $e) {
            return response()->json([
                'success' => false,
                'message' => 'WhatsApp Gateway tidak dapat dihubungi.',
            ], 503);
        }
    }

    public function disconnect(): JsonResponse {
        try {
            $url = rtrim(config('services.whatsapp.url'), '/') . '/disconnect';

            $response = Http::withHeaders([
                'x-api-token' => config('services.whatsapp.token'),
            ])->timeout(15)->post($url);

            return response()->json(
                $response->json(),
                $response->status()
            );

        } catch (ConnectionException $e) {
            Log::error('Gagal memutus koneksi WhatsApp Gateway', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'WhatsApp Gateway tidak dapat dihubungi.',
            ], 503);
        }
    }

    public function logs(): JsonResponse {
        try {
            $response = $this->gateway()->get('/logs');

            return response()->json(
                $response->json(),
                $response->status()
            );

        } catch (ConnectionException $e) {
            Log::error('Gagal mengambil log WhatsApp Gateway', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'WhatsApp Gateway tidak dapat dihubungi.',
            ], 503);
        }
    }
}

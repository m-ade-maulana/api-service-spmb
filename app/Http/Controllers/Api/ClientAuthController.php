<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\ClientDataServices;
use Exception;

class ClientAuthController extends Controller
{
    protected ClientDataServices $clientAuthServices;

    public function login(Request $request) {
        // Membuat validasi
        $validate = $request->validate([
            'username' => 'required',
            'password' => 'required|string|min:8'
        ]);

        try {
            // Ambil username dan password untuk dicocokan melalui fungsi login dari Client Data Services
            $result = $this->clientAuthServices->login($validate);

            // Kirim response success
            return response()->json([
                'status' => 'success',
                'message' => 'Login Berhasil',
                'data' => $result,
            ], 200);
        } catch(Exception $e) {
            // Kirim response failed
            return response()->json([
                'status' => 'failed',
                'message' => $e->getMessage()
            ], $e->getCode()?: 401);
        }
    }

    // Method logout user
    public function logout(Request $request)
    {
        try {
            // Hapus token yang sedang digunakan.
            $request->user()->currentAccessToken()->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Logout berhasil.',
            ], 200);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'failed',
                'message' => 'Gagal melakukan logout.',
            ], 500);
        }
    }
}

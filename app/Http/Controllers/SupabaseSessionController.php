<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class SupabaseSessionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'access_token' => ['required', 'string', 'max:8192'],
            'role' => ['required', 'in:admin,guru,osis'],
        ]);

        $supabaseUrl = config('services.supabase.url');
        $anonKey = config('services.supabase.anon_key');

        if (! $supabaseUrl || ! $anonKey) {
            return response()->json([
                'message' => 'Konfigurasi Supabase belum lengkap di file .env.',
            ], 503);
        }

        $userResponse = Http::acceptJson()
            ->withToken($validated['access_token'])
            ->withHeaders(['apikey' => $anonKey])
            ->timeout(10)
            ->get(rtrim($supabaseUrl, '/').'/auth/v1/user');

        if (! $userResponse->successful()) {
            return response()->json([
                'message' => 'Sesi Supabase tidak valid. Silakan login kembali.',
            ], 401);
        }

        $supabaseUser = $userResponse->json();
        $profile = DB::table('profiles')
            ->where('id', $supabaseUser['id'] ?? '')
            ->first(['id', 'full_name', 'role', 'is_active']);

        if (! $profile) {
            return response()->json([
                'message' => 'Profil akun belum tersedia. Pastikan tabel profiles sudah dibuat dan trigger Supabase Auth aktif.',
            ], 403);
        }

        if (! $profile->is_active) {
            return response()->json([
                'message' => 'Akun ini sedang dinonaktifkan. Hubungi administrator sekolah.',
            ], 403);
        }

        if (! in_array($profile->role, ['admin', 'guru', 'osis'], true)) {
            return response()->json([
                'message' => 'Peran akun tidak dikenali. Hubungi administrator.',
            ], 403);
        }

        if ($validated['role'] !== $profile->role) {
            return response()->json([
                'message' => 'Pilihan peran tidak sesuai dengan peran akun. Pilih peran yang terdaftar untuk akun ini.',
            ], 403);
        }

        $request->session()->regenerate();
        $request->session()->put('supabase_user', [
            'id' => $profile->id,
            'full_name' => $profile->full_name,
            'role' => $profile->role,
        ]);

        return response()->json([
            'redirect' => match ($profile->role) {
                'admin' => route('admin.dashboard'),
                'guru' => route('guru.dashboard'),
                'osis' => route('osis.dashboard'),
            },
        ]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->session()->forget('supabase_user');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}

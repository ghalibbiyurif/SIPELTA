<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureSupabaseSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $userId = $request->session()->get('supabase_user.id');
        $sessionRole = $request->session()->get('supabase_user.role');
        if (! $userId) {
            return redirect()->route('login');
        }

        $profile = DB::table('profiles')
            ->where('id', $userId)
            ->where('is_active', true)
            ->first(['id', 'full_name', 'role']);

        if (! $profile || ! in_array($profile->role, ['admin', 'guru', 'osis'], true)) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'login' => 'Sesi tidak aktif. Silakan masuk kembali atau hubungi administrator.',
            ]);
        }

        $request->session()->put('supabase_user', [
            'id' => $profile->id,
            'full_name' => $profile->full_name,
            'role' => $profile->role,
        ]);

        if ($sessionRole !== $profile->role) {
            $dashboard = match ($profile->role) {
                'admin' => 'admin.dashboard',
                'guru' => 'guru.dashboard',
                'osis' => 'osis.dashboard',
            };

            return redirect()->route($dashboard);
        }

        return $next($request);
    }
}

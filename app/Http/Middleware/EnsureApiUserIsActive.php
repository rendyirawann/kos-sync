<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Token API milik akun yang dibekukan/dinonaktifkan langsung dicabut,
 * sehingga memblokir akun di panel juga memutus aplikasi mobile.
 */
class EnsureApiUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && ($user->banned_at !== null || $user->is_active === false)) {
            $user->currentAccessToken()->delete();

            Log::channel('security')->warning('Token API ditolak: akun diblokir/nonaktif', ['user_id' => $user->getKey(), 'ip' => $request->ip()]);

            return response()->json([
                'status' => 'error',
                'message' => 'Akun Anda tidak aktif atau dibekukan. Silakan hubungi administrator.',
            ], 403);
        }

        return $next($request);
    }
}

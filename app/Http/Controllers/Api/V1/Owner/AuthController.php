<?php

namespace App\Http\Controllers\Api\V1\Owner;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\OwnerLoginRequest;
use App\Models\User;
use App\Support\ActivityRecorder;
use Illuminate\Auth\Events\Failed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Login/logout pemilik kos di aplikasi mobile memakai token Sanctum.
 * Hanya akun aktif dengan hak `owner.access` yang mendapat token.
 */
class AuthController extends ApiController
{
    /** Kemampuan token — dicek middleware `abilities:owner` di rute pemilik. */
    public const ABILITY = 'owner';

    /**
     * @throws ValidationException
     */
    public function login(OwnerLoginRequest $request): JsonResponse
    {
        $email = mb_strtolower((string) $request->validated('email'));
        $user = User::query()->where('email', $email)->first();

        if ($user === null || ! Hash::check((string) $request->validated('password'), $user->password)) {
            event(new Failed('sanctum', $user, ['email' => $email]));

            // Pesan sama untuk email tak dikenal & sandi salah: tidak membocorkan akun mana yang ada.
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi salah.']);
        }

        if ($user->banned_at !== null || $user->is_active === false) {
            throw ValidationException::withMessages(['email' => 'Akun Anda tidak aktif atau dibekukan. Silakan hubungi administrator.']);
        }

        if (! $user->can('owner.access')) {
            Log::channel('security')->warning('Login aplikasi ditolak: bukan pemilik/pengelola', ['user_id' => $user->getKey(), 'ip' => $request->ip()]);

            throw ValidationException::withMessages(['email' => 'Akun ini tidak memiliki akses pengelola kos.']);
        }

        $device = (string) ($request->validated('device_name') ?: 'Aplikasi Kos Sync');
        $token = $user->createToken(mb_substr($device, 0, 100), [self::ABILITY]);

        $user->forceFill(['last_ip' => $request->ip(), 'last_login' => now()])->save();
        Log::channel('security')->info('Login aplikasi mobile', ['user_id' => $user->getKey(), 'ip' => $request->ip(), 'device' => $device]);
        ActivityRecorder::log('login', 'Login aplikasi mobile', ['device' => $device], $user);

        return $this->ok([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
            'user' => $this->userPayload($user),
        ], 'Login berhasil.');
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->ok($this->userPayload($user));
    }

    /** Cabut token yang sedang dipakai (perangkat lain tetap login). */
    public function logout(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        // Rute ini hanya lewat token Bearer (grup api tanpa sesi), jadi selalu PersonalAccessToken.
        $user->currentAccessToken()->delete();

        return $this->ok(null, 'Anda sudah keluar.');
    }

    /** @return array{id: string, name: string, email: string, avatar_url: ?string, roles: list<string>} */
    private function userPayload(User $user): array
    {
        return [
            'id' => (string) $user->getKey(),
            'name' => (string) $user->name,
            'email' => (string) $user->email,
            'avatar_url' => $user->avatar_url,
            'roles' => $user->getRoleNames()->values()->all(),
        ];
    }
}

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
use OpenApi\Attributes as OA;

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
    #[OA\Post(
        path: '/auth/login',
        operationId: 'ownerLogin',
        summary: 'Login pemilik kos',
        description: 'Akun sama dengan panel web Kelola Kos; butuh izin owner.access. Salin token lalu klik Authorize.',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['email', 'password'], properties: [new OA\Property(property: 'email', type: 'string', format: 'email'), new OA\Property(property: 'password', type: 'string', format: 'password'), new OA\Property(property: 'device_name', type: 'string', example: 'Swagger UI', nullable: true)])),
        tags: ['Auth pemilik'],
        responses: [
            new OA\Response(response: 200, description: 'Login berhasil', content: new OA\JsonContent(allOf: [new OA\Schema(ref: '#/components/schemas/Envelope'), new OA\Schema(properties: [new OA\Property(property: 'data', properties: [new OA\Property(property: 'token', type: 'string', example: '1|AbCdEf...'), new OA\Property(property: 'token_type', type: 'string', example: 'Bearer'), new OA\Property(property: 'expires_at', type: 'string', format: 'date-time', nullable: true), new OA\Property(property: 'user', type: 'object')], type: 'object')])])),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
            new OA\Response(response: 429, ref: '#/components/responses/TooManyRequests'),
        ],
    )]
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

    #[OA\Get(
        path: '/auth/me',
        operationId: 'ownerMe',
        summary: 'Profil pemilik yang login',
        security: [['sanctum' => []]],
        tags: ['Auth pemilik'],
        responses: [
            new OA\Response(response: 200, description: 'Profil', content: new OA\JsonContent(allOf: [new OA\Schema(ref: '#/components/schemas/Envelope'), new OA\Schema(properties: [new OA\Property(property: 'data', properties: [new OA\Property(property: 'id', type: 'string'), new OA\Property(property: 'name', type: 'string'), new OA\Property(property: 'email', type: 'string', format: 'email'), new OA\Property(property: 'avatar_url', type: 'string', nullable: true), new OA\Property(property: 'roles', type: 'array', items: new OA\Items(type: 'string'))], type: 'object')])])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ],
    )]
    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->ok($this->userPayload($user));
    }

    /** Cabut token yang sedang dipakai (perangkat lain tetap login). */
    #[OA\Post(
        path: '/auth/logout',
        operationId: 'ownerLogout',
        summary: 'Keluar (cabut token ini)',
        security: [['sanctum' => []]],
        tags: ['Auth pemilik'],
        responses: [
            new OA\Response(response: 200, description: 'Berhasil', content: new OA\JsonContent(ref: '#/components/schemas/Envelope')),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
        ],
    )]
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

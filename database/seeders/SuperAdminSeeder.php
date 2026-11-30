<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Membuat akun Superadmin (pemilik kos) bila belum ada.
 *
 * Email & password diambil dari SEED_SUPERADMIN_EMAIL / SEED_SUPERADMIN_PASSWORD.
 * Bila password kosong, dibuat password acak yang ditampilkan SEKALI di
 * terminal — segera ganti setelah login pertama.
 */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $role = Role::firstOrCreate(['name' => 'Superadmin', 'guard_name' => 'web']);

        $email = (string) config('auth.superadmin.email');

        if (User::query()->where('email', $email)->exists()) {
            User::query()->where('email', $email)->first()?->assignRole($role);
            $this->command?->info('Superadmin sudah ada: ' . $email);

            return;
        }

        $configured = (string) config('auth.superadmin.password');
        $password = $configured !== '' ? $configured : Str::password(16);

        $user = User::create([
            'name' => 'Super Administrator',
            'username' => 'superadmin',
            'email' => $email,
            'password' => Hash::make($password),
            'no_wa' => '08123456789',
            'is_active' => true,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->assignRole($role);

        $this->command?->info('Superadmin dibuat: ' . $email);

        if ($configured === '') {
            $this->command?->warn('Password acak (simpan & segera ganti): ' . $password);
        }
    }
}

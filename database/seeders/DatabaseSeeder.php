<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seeder utama: role & permission, akun Superadmin, master fasilitas,
 * dan data contoh kos (hanya di environment local).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            SuperAdminSeeder::class,
            FacilitySeeder::class,
        ]);

        if (app()->environment('local')) {
            $this->call([KosDemoSeeder::class, DemoPhotoSeeder::class, DemoBookingSeeder::class]);
        }
    }
}

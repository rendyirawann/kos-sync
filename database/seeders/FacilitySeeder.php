<?php

namespace Database\Seeders;

use App\Enums\FacilityScope;
use App\Models\Facility;
use Illuminate\Database\Seeder;

/**
 * Master fasilitas standar kos. Aman dijalankan ulang (firstOrCreate).
 */
class FacilitySeeder extends Seeder
{
    /** @var list<array{0: string, 1: string, 2: FacilityScope}> */
    private const FACILITIES = [
        ['Kasur & Bantal', 'bed', FacilityScope::Room],
        ['Lemari Pakaian', 'wardrobe', FacilityScope::Room],
        ['Meja & Kursi Belajar', 'desk', FacilityScope::Room],
        ['AC', 'ac', FacilityScope::Room],
        ['Kipas Angin', 'ac', FacilityScope::Room],
        ['Kamar Mandi Dalam', 'bath', FacilityScope::Room],
        ['Water Heater', 'water', FacilityScope::Room],
        ['TV', 'tv', FacilityScope::Room],
        ['Listrik Token Sendiri', 'bolt', FacilityScope::Room],
        ['WiFi', 'wifi', FacilityScope::Both],
        ['Kamar Mandi Luar', 'bath', FacilityScope::Shared],
        ['Dapur Bersama', 'kitchen', FacilityScope::Shared],
        ['Parkir Motor', 'parking', FacilityScope::Shared],
        ['Parkir Mobil', 'parking', FacilityScope::Shared],
        ['CCTV 24 Jam', 'security', FacilityScope::Shared],
        ['Laundry', 'laundry', FacilityScope::Shared],
        ['Ruang Tamu', 'check', FacilityScope::Shared],
    ];

    public function run(): void
    {
        foreach (self::FACILITIES as $order => [$name, $icon, $scope]) {
            Facility::firstOrCreate(['name' => $name], [
                'icon' => $icon,
                'scope' => $scope,
                'sort_order' => $order,
            ]);
        }
    }
}

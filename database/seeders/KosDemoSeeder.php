<?php

namespace Database\Seeders;

use App\Enums\PropertyGender;
use App\Enums\RoomStatus;
use App\Models\Facility;
use App\Models\Property;
use App\Services\RoomTypeService;
use Illuminate\Database\Seeder;

/**
 * Data contoh: dua kos (Kos A putri, Kos B putra) dengan beberapa tipe kamar.
 * Hanya dijalankan di environment local (lihat DatabaseSeeder).
 */
class KosDemoSeeder extends Seeder
{
    public function run(RoomTypeService $roomTypes): void
    {
        if (Property::query()->exists()) {
            $this->command?->info('Data kos sudah ada, demo dilewati.');

            return;
        }

        $facility = fn (array $names) => Facility::query()->whereIn('name', $names)->pluck('id')->all();

        $kosA = Property::create([
            'name' => 'Kos Melati',
            'gender_type' => PropertyGender::Female,
            'tagline' => 'Kos putri nyaman 5 menit dari kampus',
            'description' => "Kos putri yang tenang dan bersih, dekat kampus, minimarket, dan tempat makan.\nCocok untuk mahasiswi maupun karyawati.",
            'rules' => "Jam malam pukul 22.00\nTamu lawan jenis hanya di ruang tamu\nDilarang merokok di dalam kamar\nJaga kebersihan bersama",
            'address' => 'Jl. Melati No. 12',
            'district' => 'Lowokwaru',
            'city' => 'Malang',
            'is_published' => true,
            'sort_order' => 1,
        ]);
        $kosA->facilities()->sync($facility(['WiFi', 'Dapur Bersama', 'Parkir Motor', 'CCTV 24 Jam', 'Ruang Tamu']));

        $standard = $kosA->roomTypes()->create([
            'name' => 'Kamar Standar',
            'description' => 'Kamar dengan kipas angin dan kamar mandi luar.',
            'size' => '3 x 3 m',
            'capacity' => 1,
            'price_monthly' => 750000,
            'deposit' => 200000,
            'sort_order' => 1,
        ]);
        $standard->facilities()->sync($facility(['Kasur & Bantal', 'Lemari Pakaian', 'Meja & Kursi Belajar', 'Kipas Angin', 'WiFi']));
        $roomTypes->generateRooms($standard, 4, 'A-', '1');

        $deluxe = $kosA->roomTypes()->create([
            'name' => 'Kamar AC + KM Dalam',
            'description' => 'Kamar lebih luas dengan AC dan kamar mandi dalam.',
            'size' => '3 x 4 m',
            'capacity' => 1,
            'price_monthly' => 1250000,
            'deposit' => 300000,
            'sort_order' => 2,
        ]);
        $deluxe->facilities()->sync($facility(['Kasur & Bantal', 'Lemari Pakaian', 'Meja & Kursi Belajar', 'AC', 'Kamar Mandi Dalam', 'WiFi']));
        $roomTypes->generateRooms($deluxe, 3, 'B-', '2');

        $kosB = Property::create([
            'name' => 'Kos Kenanga',
            'gender_type' => PropertyGender::Male,
            'tagline' => 'Kos putra strategis dekat pusat kota',
            'description' => 'Kos putra dengan akses 24 jam, parkir luas, dan dekat pusat kuliner.',
            'rules' => "Akses 24 jam dengan kunci pribadi\nDilarang membawa minuman keras\nTamu menginap wajib lapor",
            'address' => 'Jl. Kenanga No. 7',
            'district' => 'Klojen',
            'city' => 'Malang',
            'is_published' => true,
            'sort_order' => 2,
        ]);
        $kosB->facilities()->sync($facility(['WiFi', 'Kamar Mandi Luar', 'Parkir Motor', 'Parkir Mobil', 'Laundry']));

        $single = $kosB->roomTypes()->create([
            'name' => 'Kamar Single',
            'size' => '3 x 3 m',
            'capacity' => 1,
            'price_monthly' => 650000,
            'deposit' => 150000,
            'sort_order' => 1,
        ]);
        $single->facilities()->sync($facility(['Kasur & Bantal', 'Lemari Pakaian', 'Kipas Angin', 'WiFi']));
        $roomTypes->generateRooms($single, 5, 'K-', '1');

        $vip = $kosB->roomTypes()->create([
            'name' => 'Kamar VIP',
            'description' => 'AC, kamar mandi dalam dengan water heater, dan TV.',
            'size' => '4 x 4 m',
            'capacity' => 2,
            'price_monthly' => 1600000,
            'deposit' => 500000,
            'sort_order' => 2,
        ]);
        $vip->facilities()->sync($facility(['Kasur & Bantal', 'Lemari Pakaian', 'Meja & Kursi Belajar', 'AC', 'Kamar Mandi Dalam', 'Water Heater', 'TV', 'WiFi', 'Listrik Token Sendiri']));
        $roomTypes->generateRooms($vip, 2, 'V-', '2');

        // Variasi status agar tampilan admin & landing realistis.
        $kosB->rooms()->where('code', 'K-01')->update(['status' => RoomStatus::Occupied]);
        $kosB->rooms()->where('code', 'K-02')->update(['status' => RoomStatus::Occupied]);
        $kosA->rooms()->where('code', 'A-04')->update(['status' => RoomStatus::Maintenance]);

        $this->command?->info('Data contoh Kos Melati & Kos Kenanga dibuat.');
    }
}

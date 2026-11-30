<?php

/*
|--------------------------------------------------------------------------
| SEO
|--------------------------------------------------------------------------
|
| Nilai default meta tag untuk halaman publik. Nilai di Pengaturan (tabel
| settings) menimpa nilai ini; per halaman bisa ditimpa lagi lewat
| @section('title'), @section('meta_description') dan @section('og_image').
|
*/

return [

    'name' => env('APP_NAME', 'Kos Sync'),

    'tagline' => env('SEO_TAGLINE', 'Sewa Kamar Kos Online'),

    'description' => env('APP_DESCRIPTION', 'Cari dan sewa kamar kos dengan mudah. Lihat kamar tersedia, fasilitas, dan harga, lalu ajukan sewa dengan konfirmasi via WhatsApp dan email.'),

    'keywords' => env('SEO_KEYWORDS', 'kos, kost, sewa kamar kos, kamar kos tersedia, kos bulanan, kos putra, kos putri, kos campur, booking kos'),

    // Relatif terhadap public/ atau URL absolut.
    'og_image' => env('SEO_OG_IMAGE', 'og-image.png'),

    'locale' => 'id_ID',

    // Path privat yang tidak boleh diindeks (dipakai robots.txt & header X-Robots-Tag).
    'private_paths' => [
        '/admin',
        '/pesanan',
        '/api',
        '/broadcasting',
    ],

    // Lama cache sitemap.xml dalam detik.
    'sitemap_ttl' => (int) env('SEO_SITEMAP_TTL', 3600),
];

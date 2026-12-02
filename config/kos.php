<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi Bisnis Kos
|--------------------------------------------------------------------------
|
| Nilai default. Semuanya bisa diubah pemilik dari menu
| Admin → Pengaturan Kos (disimpan di tabel settings dengan prefix "kos_").
|
*/

return [

    // Nomor WhatsApp pemilik (format 62xxxxxxxxxx) untuk tombol "Konfirmasi via WA".
    'whatsapp' => env('KOS_WHATSAPP', ''),

    // Email penerima notifikasi pengajuan sewa & konfirmasi pembayaran.
    'notification_email' => env('KOS_NOTIFICATION_EMAIL', env('MAIL_FROM_ADDRESS')),

    // Instruksi pembayaran (rekening/e-wallet) yang tampil ke penyewa.
    'payment_instructions' => env('KOS_PAYMENT_INSTRUCTIONS', "Transfer ke rekening berikut:\nBank BCA 1234567890 a.n. Pemilik Kos\n\nSertakan kode pesanan di berita transfer."),

    // Skema pembayaran awal: "first_month" (bulan pertama + deposit) atau "full" (seluruh durasi + deposit).
    'payment_scheme' => env('KOS_PAYMENT_SCHEME', 'first_month'),

    /*
    | Tagihan bulanan & pengingat otomatis (untuk penghuni aktif).
    | Tagihan dibuat N hari sebelum jatuh tempo; pengingat dikirim pada
    | H-x yang tercantum, lalu berkala saat terlambat.
    */
    'invoice_lookahead_days' => (int) env('KOS_INVOICE_LOOKAHEAD_DAYS', 7),
    'reminder_days_before' => env('KOS_REMINDER_DAYS_BEFORE', '3,1,0'),
    'overdue_reminder_every_days' => (int) env('KOS_OVERDUE_REMINDER_EVERY_DAYS', 2),
    'overdue_max_reminders' => (int) env('KOS_OVERDUE_MAX_REMINDERS', 5),
    'owner_daily_digest' => (bool) env('KOS_OWNER_DAILY_DIGEST', true),

    // Kirim WhatsApp otomatis lewat gateway (butuh token; lihat config/services.php "fonnte").
    'wa_gateway' => env('KOS_WA_GATEWAY', 'none'),

    // Batas waktu pembayaran setelah pemilik mengonfirmasi (jam).
    'payment_deadline_hours' => (int) env('KOS_PAYMENT_DEADLINE_HOURS', 24),

    // Rentang durasi sewa yang bisa dipilih penyewa (bulan).
    'min_duration_months' => (int) env('KOS_MIN_DURATION_MONTHS', 1),
    'max_duration_months' => (int) env('KOS_MAX_DURATION_MONTHS', 12),

    // Seberapa jauh ke depan tanggal mulai sewa boleh dipilih (hari).
    'max_start_days_ahead' => (int) env('KOS_MAX_START_DAYS_AHEAD', 90),

    // Teks hero landing page.
    'hero_title' => env('KOS_HERO_TITLE', 'Cari Kos Impian & Sewa Kamarnya dalam Satu Aplikasi'),
    'hero_subtitle' => env('KOS_HERO_SUBTITLE', 'Lihat kamar yang masih tersedia, bandingkan fasilitas dan harga, lalu ajukan sewa dalam hitungan menit. Konfirmasi cepat via WhatsApp & email.'),

    // Batas unggah foto (kilobyte) dan jumlah per unggahan.
    'image_max_kb' => (int) env('KOS_IMAGE_MAX_KB', 4096),
    'image_max_files' => 10,
    'proof_max_kb' => (int) env('KOS_PROOF_MAX_KB', 4096),

    // Testimoni di landing page. Bagian ini KOSONGKAN atau GANTI dengan testimoni
    // penghuni asli sebelum go-live; contoh hanya untuk demo (KOS_DEMO_TESTIMONIALS=true).
    'testimonials' => env('KOS_DEMO_TESTIMONIALS', false) ? [
        ['name' => 'Siti N.', 'role' => 'Mahasiswi', 'quote' => 'Cari kamar jadi gampang, lihat fotonya, pilih kamar, langsung dikonfirmasi lewat WA. Prosesnya cepat!'],
        ['name' => 'Andi P.', 'role' => 'Karyawan', 'quote' => 'Harga dan fasilitas tiap kamar jelas dari awal, jadi tidak ada biaya kejutan.'],
        ['name' => 'Dewi A.', 'role' => 'Penghuni Kos Melati', 'quote' => 'Bayar tinggal isi form dan unggah bukti transfer. Rapi dan ada riwayatnya.'],
    ] : [],

    // Metode pembayaran yang dapat dipilih di form konfirmasi.
    'payment_methods' => [
        'Transfer Bank',
        'E-Wallet (DANA/OVO/GoPay/ShopeePay)',
        'QRIS',
        'Tunai',
    ],
];

<?php

namespace App\Exceptions;

use DomainException;

/**
 * Aksi tidak valid untuk kondisi data saat ini (mis. mengonfirmasi pesanan
 * yang sudah dibatalkan). Pesan selalu ramah pengguna (Bahasa Indonesia)
 * dan aman ditampilkan sebagai flash message.
 */
class BookingStateException extends DomainException {}

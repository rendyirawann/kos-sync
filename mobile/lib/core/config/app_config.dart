import 'package:flutter/foundation.dart';

/// Konfigurasi koneksi ke server Kos Sync (Laravel).
///
/// Urutan prioritas alamat server:
/// 1. Disimpan pengguna di layar Pengaturan (`terapkan`),
/// 2. `--dart-define=API_BASE_URL=https://domain-anda`,
/// 3. Bawaan: origin halaman (web) atau `10.0.2.2:8881` (emulator Android →
///    `php artisan serve --port=8881` di komputer pengembang).
class AppConfig {
  const AppConfig._();

  static const String _fromDefine = String.fromEnvironment('API_BASE_URL');

  static String _baseUrl = _default();

  static const Duration connectTimeout = Duration(seconds: 15);
  static const Duration receiveTimeout = Duration(seconds: 30);

  /// Alamat server tanpa garis miring di akhir, mis. `https://kos.example.com`.
  static String get baseUrl => _baseUrl;

  static String get apiUrl => '$_baseUrl/api/v1';

  static String _default() {
    if (_fromDefine.isNotEmpty) {
      return _normalize(_fromDefine);
    }
    if (kIsWeb) {
      return Uri.base.origin;
    }
    return defaultTargetPlatform == TargetPlatform.android ? 'http://10.0.2.2:8881' : 'http://127.0.0.1:8881';
  }

  /// Ganti alamat server (null/kosong = kembali ke bawaan).
  static void terapkan(String? url) {
    _baseUrl = (url == null || url.trim().isEmpty) ? _default() : _normalize(url);
  }

  static String _normalize(String url) {
    var hasil = url.trim();
    while (hasil.endsWith('/')) {
      hasil = hasil.substring(0, hasil.length - 1);
    }
    return hasil;
  }

  /// URL media dari server (foto kos) memakai APP_URL server. Di emulator/HP
  /// host itu (127.0.0.1) tidak terjangkau, jadi origin-nya diganti dengan
  /// alamat server yang sedang dipakai aplikasi.
  static String media(String url) {
    final uri = Uri.tryParse(url);
    final base = Uri.tryParse(_baseUrl);
    if (uri == null || base == null || !uri.path.startsWith('/storage/')) {
      return url;
    }
    return uri.replace(scheme: base.scheme, host: base.host, port: base.hasPort ? base.port : null).toString();
  }
}

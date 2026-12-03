import 'dart:convert';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';

/// Pesanan yang tersimpan di perangkat (penyewa tidak punya akun; akses
/// pesanan memakai kode + nomor WhatsApp, jadi pasangan itu disimpan aman).
class SavedBooking {
  const SavedBooking({required this.code, required this.phone, required this.propertyName, required this.savedAt});

  factory SavedBooking.fromJson(Map<String, dynamic> json) => SavedBooking(
    code: json['code'] as String,
    phone: json['phone'] as String,
    propertyName: json['property'] as String? ?? '',
    savedAt: DateTime.tryParse(json['saved_at'] as String? ?? '') ?? DateTime.now(),
  );

  final String code;
  final String phone;
  final String propertyName;
  final DateTime savedAt;

  Map<String, dynamic> toJson() => {'code': code, 'phone': phone, 'property': propertyName, 'saved_at': savedAt.toIso8601String()};
}

/// Penyimpanan terenkripsi (Keychain / Keystore / WebCrypto) untuk data kecil aplikasi.
class SecureStore {
  const SecureStore();

  static const _storage = FlutterSecureStorage();
  static const _kBookings = 'kossync.bookings';
  static const _kBaseUrl = 'kossync.base_url';
  static const _kOwner = 'kossync.owner_session';

  Future<List<SavedBooking>> readBookings() async {
    try {
      final raw = await _storage.read(key: _kBookings);
      if (raw == null || raw.isEmpty) {
        return [];
      }
      return (jsonDecode(raw) as List).map((e) => SavedBooking.fromJson((e as Map).cast<String, dynamic>())).toList();
    } catch (_) {
      // Data rusak/tidak terbaca: anggap kosong daripada membuat aplikasi gagal dibuka.
      return [];
    }
  }

  Future<void> writeBookings(List<SavedBooking> bookings) =>
      _storage.write(key: _kBookings, value: jsonEncode(bookings.map((b) => b.toJson()).toList()));

  Future<String?> readBaseUrl() async {
    try {
      return await _storage.read(key: _kBaseUrl);
    } catch (_) {
      return null;
    }
  }

  Future<void> writeBaseUrl(String? url) =>
      url == null || url.isEmpty ? _storage.delete(key: _kBaseUrl) : _storage.write(key: _kBaseUrl, value: url);

  /// Sesi pemilik: `{token, name, email}`; null bila belum/sudah keluar.
  Future<Map<String, dynamic>?> readOwnerSession() async {
    try {
      final raw = await _storage.read(key: _kOwner);
      return raw == null || raw.isEmpty ? null : (jsonDecode(raw) as Map).cast<String, dynamic>();
    } catch (_) {
      return null;
    }
  }

  Future<void> writeOwnerSession(Map<String, dynamic>? session) =>
      session == null ? _storage.delete(key: _kOwner) : _storage.write(key: _kOwner, value: jsonEncode(session));
}

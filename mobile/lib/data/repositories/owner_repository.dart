import 'dart:typed_data';

import '../../core/network/api_client.dart';
import '../models/owner_models.dart';

/// Akses API pemilik kos (butuh token; lihat [ApiClient.token]).
class OwnerRepository {
  const OwnerRepository(this._api);

  final ApiClient _api;

  /// Login → `(token, user)`.
  Future<(String, OwnerUser)> login(String email, String password, String deviceName) async {
    final res = await _api.post('/auth/login', data: {'email': email, 'password': password, 'device_name': deviceName});
    return (res.map['token'] as String, OwnerUser.fromJson((res.map['user'] as Map).cast<String, dynamic>()));
  }

  Future<void> logout() => _api.post('/auth/logout');

  Future<OwnerDashboard> dashboard() async => OwnerDashboard.fromJson((await _api.get('/owner/dashboard')).map);

  Future<OwnerPage<OwnerBooking>> bookings({String? status, String? query}) async {
    final res = await _api.get('/owner/bookings', query: {'status': status, 'q': query});
    return OwnerPage(items: res.list.map(OwnerBooking.fromJson).toList(), counts: _counts(res.meta['counts']), total: _total(res.meta));
  }

  Future<OwnerBooking> booking(String code) async => OwnerBooking.fromJson((await _api.get('/owner/bookings/$code')).map);

  /// Aksi status pesanan: confirm, reject, cancel, complete.
  Future<(OwnerBooking, String)> bookingAction(String code, String action, {String? note}) async {
    final res = await _api.post('/owner/bookings/$code/$action', data: {if (note != null && note.isNotEmpty) 'note': note});
    return (OwnerBooking.fromJson(res.map), res.message);
  }

  /// Verifikasi (`verify`) atau tolak (`reject`) bukti pembayaran.
  Future<(OwnerBooking, String)> paymentAction(String code, int paymentId, String action, {String? note}) async {
    final res = await _api.post(
      '/owner/bookings/$code/payments/$paymentId/$action',
      data: {if (note != null && note.isNotEmpty) 'note': note},
    );
    return (OwnerBooking.fromJson(res.map), res.message);
  }

  Future<Uint8List> proof(String url) => _api.bytes(url);

  Future<OwnerPage<OwnerInvoice>> invoices({String status = 'open'}) async {
    final res = await _api.get('/owner/invoices', query: {'status': status});
    return OwnerPage(items: res.list.map(OwnerInvoice.fromJson).toList(), counts: _counts(res.meta['counts']), total: _total(res.meta));
  }

  Future<String> markPaid(String number, String paidVia, {String? note}) async => (await _api.post(
    '/owner/invoices/$number/mark-paid',
    data: {'paid_via': paidVia, if (note != null && note.isNotEmpty) 'note': note},
  )).message;

  Future<String> remind(String number) async => (await _api.post('/owner/invoices/$number/remind')).message;

  Map<String, int> _counts(Object? raw) =>
      raw is Map ? raw.map((k, v) => MapEntry('$k', v is num ? v.toInt() : int.tryParse('$v') ?? 0)) : const {};

  int _total(Map<String, dynamic> meta) => (meta['total'] as num?)?.toInt() ?? 0;
}

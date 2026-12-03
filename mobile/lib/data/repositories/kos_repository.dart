import 'package:dio/dio.dart';

import '../../core/network/api_client.dart';
import '../models/models.dart';

/// Data bukti pembayaran yang dikirim dari form (pesanan maupun tagihan).
class PaymentInput {
  const PaymentInput({
    required this.phone,
    required this.payerName,
    required this.method,
    required this.amount,
    required this.transferredAt,
    this.notes,
    this.proofBytes,
    this.proofName,
  });

  final String phone;
  final String payerName;
  final String method;
  final int amount;
  final String transferredAt;
  final String? notes;
  final List<int>? proofBytes;
  final String? proofName;

  FormData toFormData() => FormData.fromMap({
    'phone': phone,
    'payer_name': payerName,
    'payment_method': method,
    'amount': amount,
    'transferred_at': transferredAt,
    if (notes != null && notes!.isNotEmpty) 'notes': notes,
    if (proofBytes != null) 'proof': MultipartFile.fromBytes(proofBytes!, filename: proofName ?? 'bukti.jpg'),
  });
}

/// Semua akses API publik Kos Sync dari aplikasi penyewa.
class KosRepository {
  const KosRepository(this._api);

  final ApiClient _api;

  Future<AppSettings> settings() async => AppSettings.fromJson((await _api.get('/config')).map);

  Future<List<Property>> properties({String? query, String? gender}) async {
    final res = await _api.get('/properties', query: {'q': query, 'gender': gender});
    return res.list.map(Property.fromJson).toList();
  }

  Future<Property> property(String slug) async => Property.fromJson((await _api.get('/properties/$slug')).map);

  /// Kirim pengajuan sewa. Mengembalikan pesanan baru beserta pesan server.
  Future<(Booking, String)> submitBooking(String slug, Map<String, dynamic> data) async {
    final res = await _api.post('/properties/$slug/bookings', data: data);
    return (Booking.fromJson(res.map), res.message);
  }

  Future<Booking> lookup(String code, String phone) async =>
      Booking.fromJson((await _api.post('/bookings/lookup', data: {'code': code, 'phone': phone})).map);

  Future<String> payBooking(String code, PaymentInput input) async =>
      (await _api.post('/bookings/$code/payments', data: input.toFormData())).message;

  Future<String> payInvoice(String number, PaymentInput input) async =>
      (await _api.post('/invoices/$number/payments', data: input.toFormData())).message;
}

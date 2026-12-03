/// Kesalahan dari server atau jaringan, dengan pesan siap tampil (Bahasa Indonesia).
class ApiException implements Exception {
  const ApiException(this.message, {this.statusCode, this.errors = const {}});

  final String message;
  final int? statusCode;

  /// Error validasi per field: `{ "customer_phone": ["Nomor WhatsApp ..."] }`.
  final Map<String, List<String>> errors;

  /// Pesan pertama untuk field tertentu (untuk ditampilkan di bawah input).
  String? field(String name) {
    final list = errors[name];
    return (list == null || list.isEmpty) ? null : list.first;
  }

  /// Pesan paling spesifik: error field pertama, atau pesan umum.
  String get detail => errors.values.expand((e) => e).firstOrNull ?? message;

  @override
  String toString() => detail;
}

import 'package:intl/intl.dart';

/// Format tampilan uang & tanggal (locale Indonesia).
class Fmt {
  const Fmt._();

  static final NumberFormat _rupiah = NumberFormat.currency(locale: 'id_ID', symbol: 'Rp', decimalDigits: 0);
  static final NumberFormat _angka = NumberFormat.decimalPattern('id_ID');

  /// 1500000 → "Rp1.500.000".
  static String rupiah(num value) => _rupiah.format(value);

  /// 1500000 → "1.500.000" (untuk isian nominal).
  static String angka(num value) => _angka.format(value);

  /// "2027-01-05" → "5 Januari 2027".
  static String tanggal(String? iso) {
    final date = iso == null ? null : DateTime.tryParse(iso);
    return date == null ? '-' : DateFormat('d MMMM y', 'id_ID').format(date.toLocal());
  }

  /// "2027-01-05" → "5 Jan 2027" (untuk rentang tanggal yang sempit).
  static String tanggalSingkat(String? iso) {
    final date = iso == null ? null : DateTime.tryParse(iso);
    return date == null ? '-' : DateFormat('d MMM y', 'id_ID').format(date.toLocal());
  }

  /// ISO datetime → "5 Jan 2027, 14.30".
  static String waktu(String? iso) {
    final date = iso == null ? null : DateTime.tryParse(iso);
    return date == null ? '-' : DateFormat('d MMM y, HH.mm', 'id_ID').format(date.toLocal());
  }

  /// DateTime → "2027-01-05" (format yang diminta API).
  static String isoDate(DateTime date) => DateFormat('yyyy-MM-dd').format(date);
}

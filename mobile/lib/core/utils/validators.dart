/// Validasi sisi aplikasi — cermin aturan FormRequest di server agar
/// pengguna mendapat umpan balik sebelum data dikirim.
class Validators {
  const Validators._();

  static final RegExp _phone = RegExp(r'^(\+?62|0)8[0-9\s\-]{7,14}$');
  static final RegExp _name = RegExp(r"^[\p{L}\s.'\-]+$", unicode: true);
  static final RegExp _email = RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$');
  static final RegExp _bookingCode = RegExp(r'^KS-\d{6}-[A-Z0-9]{5}$');

  static String? name(String? value) {
    final v = (value ?? '').trim();
    if (v.length < 3) {
      return 'Nama minimal 3 karakter.';
    }
    if (v.length > 120) {
      return 'Nama maksimal 120 karakter.';
    }
    return _name.hasMatch(v) ? null : 'Nama hanya boleh berisi huruf, spasi, titik, atau tanda petik.';
  }

  static String? phone(String? value) {
    final v = (value ?? '').trim();
    if (v.isEmpty) {
      return 'Nomor WhatsApp wajib diisi.';
    }
    return _phone.hasMatch(v) ? null : 'Format nomor WhatsApp tidak valid (contoh: 081234567890).';
  }

  static String? email(String? value) {
    final v = (value ?? '').trim();
    if (v.isEmpty) {
      return 'Email wajib diisi.';
    }
    return _email.hasMatch(v) && v.length <= 150 ? null : 'Format email tidak valid.';
  }

  static String? bookingCode(String? value) {
    final v = (value ?? '').trim().toUpperCase();
    if (v.isEmpty) {
      return 'Kode pesanan wajib diisi.';
    }
    return _bookingCode.hasMatch(v) ? null : 'Format kode: KS-YYMMDD-XXXXX.';
  }

  static String? required(String? value, String label) => (value ?? '').trim().isEmpty ? '$label wajib diisi.' : null;
}

import 'package:flutter/material.dart';

/// Token warna Kos Sync — sama dengan tema web (Tailwind `brand-*` teal + aksen amber).
class AppColors {
  const AppColors._();

  static const Color brand50 = Color(0xFFF0FDFA);
  static const Color brand100 = Color(0xFFCCFBF1);
  static const Color brand200 = Color(0xFF99F6E4);
  static const Color brand500 = Color(0xFF14B8A6);
  static const Color brand600 = Color(0xFF0D9488);
  static const Color brand700 = Color(0xFF0F766E);
  static const Color brand800 = Color(0xFF115E59);
  static const Color brand950 = Color(0xFF042F2E);

  static const Color amber = Color(0xFFF59E0B);
  static const Color amberSoft = Color(0xFFFEF3C7);

  static const Color ink = Color(0xFF0F172A);
  static const Color slate600 = Color(0xFF475569);
  static const Color slate500 = Color(0xFF64748B);
  static const Color slate400 = Color(0xFF94A3B8);
  static const Color slate200 = Color(0xFFE2E8F0);
  static const Color slate100 = Color(0xFFF1F5F9);
  static const Color background = Color(0xFFF8FAFC);

  static const Color success = Color(0xFF059669);
  static const Color successSoft = Color(0xFFD1FAE5);
  static const Color danger = Color(0xFFE11D48);
  static const Color dangerSoft = Color(0xFFFFE4E6);
  static const Color info = Color(0xFF0284C7);
  static const Color infoSoft = Color(0xFFE0F2FE);
  static const Color whatsapp = Color(0xFF1DA851);

  /// Gradasi merek untuk header & kartu utama (sama dengan logo).
  static const LinearGradient brandGradient = LinearGradient(
    begin: Alignment.topLeft,
    end: Alignment.bottomRight,
    colors: [brand500, brand700],
  );

  static const LinearGradient heroGradient = LinearGradient(
    begin: Alignment.topCenter,
    end: Alignment.bottomCenter,
    colors: [Color(0xFF0F766E), Color(0xFF115E59)],
  );

  /// Warna badge dari nama warna status server (Bootstrap) atau tone (tagihan).
  static (Color fg, Color bg) tone(String name) => switch (name) {
    'success' || 'emerald' => (success, successSoft),
    'warning' || 'amber' => (const Color(0xFFB45309), amberSoft),
    'danger' || 'rose' => (danger, dangerSoft),
    'info' || 'sky' || 'primary' => (info, infoSoft),
    _ => (slate600, slate100),
  };
}

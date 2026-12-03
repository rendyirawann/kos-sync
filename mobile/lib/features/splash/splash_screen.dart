import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_animate/flutter_animate.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/theme/app_colors.dart';
import '../../data/providers.dart';

/// Layar pembuka: logo beranimasi sambil memuat pengaturan server.
class SplashScreen extends ConsumerStatefulWidget {
  const SplashScreen({super.key});

  @override
  ConsumerState<SplashScreen> createState() => _SplashScreenState();
}

class _SplashScreenState extends ConsumerState<SplashScreen> {
  @override
  void initState() {
    super.initState();
    _start();
  }

  Future<void> _start() async {
    // Tunggu minimal 1,2 dtk agar animasi terlihat; gagal memuat tetap lanjut (ditangani tiap layar).
    await Future.wait([
      Future<void>.delayed(const Duration(milliseconds: 1200)),
      ref.read(appSettingsProvider.future).timeout(const Duration(seconds: 4)).then((_) {}, onError: (_) {}),
    ]);
    if (mounted) {
      context.go('/');
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    body: Container(
      width: double.infinity,
      decoration: const BoxDecoration(gradient: AppColors.heroGradient),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Image.asset(
            'assets/logo/splash_logo.png',
            width: 132,
            height: 132,
          ).animate().scale(begin: const Offset(0.7, 0.7), duration: 500.ms, curve: Curves.easeOutBack).fadeIn(duration: 400.ms),
          const SizedBox(height: 20),
          const Text(
            'Kos Sync',
            style: TextStyle(color: Colors.white, fontSize: 28, fontWeight: FontWeight.w800),
          ).animate().fadeIn(delay: 250.ms, duration: 400.ms).slideY(begin: 0.3, end: 0),
          const SizedBox(height: 6),
          Text(
            'Cari kos · Ajukan sewa · Bayar tagihan',
            style: TextStyle(color: Colors.white.withValues(alpha: 0.75)),
          ).animate().fadeIn(delay: 450.ms, duration: 400.ms),
          const SizedBox(height: 48),
          const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2.4, color: AppColors.amber)),
        ],
      ),
    ),
  );
}

import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../network/api_exception.dart';
import '../theme/app_colors.dart';
import '../theme/app_theme.dart';

/// Logo Kos Sync (hasil `tool/buat_ikon.py`).
class KsLogo extends StatelessWidget {
  const KsLogo({super.key, this.size = 40});

  final double size;

  @override
  Widget build(BuildContext context) => ClipRRect(
    borderRadius: BorderRadius.circular(size * 0.24),
    child: Image.asset('assets/logo/logo_mark.png', width: size, height: size, filterQuality: FilterQuality.medium),
  );
}

/// Foto dari server dengan placeholder & fallback saat gagal dimuat.
class NetImage extends StatelessWidget {
  const NetImage(this.url, {super.key, this.fit = BoxFit.cover, this.height, this.width});

  final String? url;
  final BoxFit fit;
  final double? height;
  final double? width;

  @override
  Widget build(BuildContext context) {
    final placeholder = Container(
      height: height,
      width: width,
      decoration: const BoxDecoration(gradient: AppColors.brandGradient),
      alignment: Alignment.center,
      child: Icon(Icons.apartment_rounded, color: Colors.white.withValues(alpha: 0.7), size: 40),
    );
    if (url == null || url!.isEmpty) {
      return placeholder;
    }
    return Image.network(
      url!,
      fit: fit,
      height: height,
      width: width,
      // Web debug (origin beda dengan server): foto /storage tetap tampil lewat <img>.
      webHtmlElementStrategy: WebHtmlElementStrategy.fallback,
      errorBuilder: (_, _, _) => placeholder,
      loadingBuilder: (context, child, progress) =>
          progress == null ? child : Container(height: height, width: width, color: AppColors.slate100),
    );
  }
}

/// Badge status berwarna (tone dari server).
class StatusBadge extends StatelessWidget {
  const StatusBadge(this.label, {super.key, required this.tone, this.icon});

  final String label;
  final String tone;
  final IconData? icon;

  @override
  Widget build(BuildContext context) {
    final (fg, bg) = AppColors.tone(tone);
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(99)),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          if (icon != null) ...[Icon(icon, size: 13, color: fg), const SizedBox(width: 4)],
          Text(
            label,
            style: TextStyle(color: fg, fontSize: 12, fontWeight: FontWeight.w700),
          ),
        ],
      ),
    );
  }
}

/// Ikon Material untuk kunci ikon fasilitas dari server (sama dengan `x-facility-icon`).
IconData facilityIcon(String key) => switch (key) {
  'wifi' => Icons.wifi_rounded,
  'ac' => Icons.ac_unit_rounded,
  'bed' => Icons.bed_rounded,
  'bath' => Icons.bathtub_outlined,
  'wardrobe' => Icons.checkroom_rounded,
  'desk' => Icons.desk_rounded,
  'tv' => Icons.tv_rounded,
  'kitchen' => Icons.soup_kitchen_outlined,
  'laundry' => Icons.local_laundry_service_outlined,
  'parking' => Icons.two_wheeler_rounded,
  'security' => Icons.videocam_outlined,
  'water' => Icons.water_drop_outlined,
  'bolt' => Icons.bolt_rounded,
  _ => Icons.check_circle_outline_rounded,
};

class FacilityChip extends StatelessWidget {
  const FacilityChip({super.key, required this.name, required this.icon});

  final String name;
  final String icon;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
    decoration: BoxDecoration(
      color: AppColors.brand50,
      borderRadius: BorderRadius.circular(10),
      border: Border.all(color: AppColors.brand100),
    ),
    child: Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(facilityIcon(icon), size: 15, color: AppColors.brand700),
        const SizedBox(width: 6),
        Text(
          name,
          style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600, color: AppColors.brand800),
        ),
      ],
    ),
  );
}

class SectionTitle extends StatelessWidget {
  const SectionTitle(this.title, {super.key, this.trailing});

  final String title;
  final Widget? trailing;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(bottom: AppSpacing.md),
    child: Row(
      children: [
        Expanded(
          child: Text(title, style: Theme.of(context).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w800)),
        ),
        ?trailing,
      ],
    ),
  );
}

/// Tampilan error dengan tombol coba lagi.
class ErrorView extends StatelessWidget {
  const ErrorView({super.key, required this.error, this.onRetry});

  final Object error;
  final VoidCallback? onRetry;

  @override
  Widget build(BuildContext context) {
    final message = error is ApiException ? (error as ApiException).detail : 'Terjadi kesalahan. Silakan coba lagi.';
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(AppSpacing.xl),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              padding: const EdgeInsets.all(18),
              decoration: const BoxDecoration(color: AppColors.dangerSoft, shape: BoxShape.circle),
              child: const Icon(Icons.wifi_off_rounded, color: AppColors.danger, size: 32),
            ),
            const SizedBox(height: AppSpacing.lg),
            Text(
              message,
              textAlign: TextAlign.center,
              style: const TextStyle(color: AppColors.slate600, height: 1.5),
            ),
            if (onRetry != null) ...[
              const SizedBox(height: AppSpacing.lg),
              OutlinedButton.icon(
                style: OutlinedButton.styleFrom(minimumSize: const Size(160, 46)),
                onPressed: onRetry,
                icon: const Icon(Icons.refresh_rounded),
                label: const Text('Coba lagi'),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

/// Keadaan kosong dengan ilustrasi ikon.
class EmptyView extends StatelessWidget {
  const EmptyView({super.key, required this.icon, required this.title, required this.message, this.action});

  final IconData icon;
  final String title;
  final String message;
  final Widget? action;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.all(AppSpacing.xl),
    child: Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          padding: const EdgeInsets.all(20),
          decoration: const BoxDecoration(color: AppColors.brand50, shape: BoxShape.circle),
          child: Icon(icon, color: AppColors.brand600, size: 34),
        ),
        const SizedBox(height: AppSpacing.lg),
        Text(
          title,
          textAlign: TextAlign.center,
          style: Theme.of(context).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w800),
        ),
        const SizedBox(height: AppSpacing.sm),
        Text(
          message,
          textAlign: TextAlign.center,
          style: const TextStyle(color: AppColors.slate500, height: 1.5),
        ),
        if (action != null) ...[const SizedBox(height: AppSpacing.lg), action!],
      ],
    ),
  );
}

/// Baris label–nilai untuk ringkasan pesanan/biaya.
class InfoRow extends StatelessWidget {
  const InfoRow(this.label, this.value, {super.key, this.bold = false, this.valueColor});

  final String label;
  final String value;
  final bool bold;
  final Color? valueColor;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.symmetric(vertical: 6),
    child: Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Expanded(
          flex: 2,
          child: Text(label, style: const TextStyle(color: AppColors.slate500)),
        ),
        const SizedBox(width: AppSpacing.md),
        Expanded(
          flex: 3,
          child: Text(
            value,
            textAlign: TextAlign.right,
            style: TextStyle(fontWeight: bold ? FontWeight.w800 : FontWeight.w600, color: valueColor ?? AppColors.ink),
          ),
        ),
      ],
    ),
  );
}

/// Buka tautan luar (WhatsApp, panel web). Menampilkan snackbar bila gagal.
Future<void> openExternal(BuildContext context, String? url) async {
  final uri = url == null ? null : Uri.tryParse(url);
  final opened = uri != null && await launchUrl(uri, mode: LaunchMode.externalApplication);
  if (!opened && context.mounted) {
    ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Tautan tidak dapat dibuka di perangkat ini.')));
  }
}

void showMessage(BuildContext context, String message, {bool error = false}) {
  ScaffoldMessenger.of(context)
    ..hideCurrentSnackBar()
    ..showSnackBar(SnackBar(content: Text(message), backgroundColor: error ? AppColors.danger : AppColors.ink));
}

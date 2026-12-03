import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/config/app_config.dart';
import '../../core/theme/app_colors.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/responsive.dart';
import '../../data/owner_providers.dart';
import '../../data/providers.dart';

const String appVersion = '1.0.0';

/// Tab Lainnya: kontak pemilik, panel pemilik (web), alamat server, tentang aplikasi.
class MoreScreen extends ConsumerWidget {
  const MoreScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final settings = ref.watch(appSettingsProvider).value;
    final appName = settings?.appName ?? 'Kos Sync';
    final owner = ref.watch(ownerSessionProvider).value;

    return Scaffold(
      appBar: AppBar(title: const Text('Lainnya')),
      body: ListView(
        padding: pagePadding(context),
        children: [
          Container(
            padding: const EdgeInsets.all(AppSpacing.lg),
            decoration: BoxDecoration(gradient: AppColors.heroGradient, borderRadius: BorderRadius.circular(AppSpacing.radius)),
            child: Row(
              children: [
                const KsLogo(size: 56),
                const SizedBox(width: AppSpacing.md),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        appName,
                        style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w800, fontSize: 19),
                      ),
                      Text(
                        settings?.tagline.isNotEmpty == true ? settings!.tagline : 'Sewa kamar kos online',
                        style: const TextStyle(color: Colors.white70),
                      ),
                      const SizedBox(height: 4),
                      Text('Versi $appVersion', style: const TextStyle(color: Colors.white54, fontSize: 12)),
                    ],
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: AppSpacing.xl),
          const _GroupLabel('Bantuan'),
          _MenuCard(
            children: [
              _MenuTile(
                icon: Icons.chat_rounded,
                iconColor: AppColors.whatsapp,
                title: 'Hubungi pemilik kos',
                subtitle: 'Tanya kamar, survei lokasi, atau pembayaran',
                onTap: settings?.whatsappUrl == null ? null : () => openExternal(context, settings!.whatsappUrl),
              ),
              _MenuTile(
                icon: Icons.public_rounded,
                title: 'Buka website',
                subtitle: AppConfig.baseUrl,
                onTap: () => openExternal(context, AppConfig.baseUrl),
              ),
            ],
          ),
          const SizedBox(height: AppSpacing.lg),
          const _GroupLabel('Pemilik kos'),
          _MenuCard(
            children: [
              _MenuTile(
                icon: Icons.admin_panel_settings_outlined,
                title: owner == null ? 'Masuk sebagai pemilik' : 'Mode pemilik (${owner.name})',
                subtitle: 'Konfirmasi pesanan, cek bukti bayar & tagih penghuni',
                onTap: () => context.go('/pemilik'),
              ),
              _MenuTile(
                icon: Icons.dashboard_customize_rounded,
                title: 'Panel web Kelola Kos',
                subtitle: 'Kelola kamar, foto & pengaturan (lewat browser)',
                onTap: settings == null ? null : () => openExternal(context, settings.ownerPanelUrl),
              ),
            ],
          ),
          const SizedBox(height: AppSpacing.lg),
          const _GroupLabel('Aplikasi'),
          _MenuCard(
            children: [
              _MenuTile(
                icon: Icons.dns_rounded,
                title: 'Alamat server',
                subtitle: AppConfig.baseUrl,
                onTap: () => _editServer(context, ref),
              ),
              _MenuTile(
                icon: Icons.info_outline_rounded,
                title: 'Tentang aplikasi',
                subtitle: 'Lisensi & kredit foto',
                onTap: () => showAboutDialog(
                  context: context,
                  applicationName: appName,
                  applicationVersion: appVersion,
                  applicationIcon: const KsLogo(size: 48),
                  children: const [
                    Text(
                      'Foto contoh kos berasal dari Wikimedia Commons dengan lisensi bebas '
                      '(CC0 / CC BY / CC BY-SA); nama pembuat tercantum di keterangan setiap foto.',
                      style: TextStyle(height: 1.5),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Future<void> _editServer(BuildContext context, WidgetRef ref) async {
    final controller = TextEditingController(text: AppConfig.baseUrl);
    final result = await showDialog<String>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Alamat server'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Isi alamat website Kos Sync, mis. https://kos.domainanda.com. '
              'Untuk emulator Android gunakan http://10.0.2.2:8881.',
              style: TextStyle(color: AppColors.slate500, height: 1.5, fontSize: 13),
            ),
            const SizedBox(height: AppSpacing.md),
            TextField(controller: controller, keyboardType: TextInputType.url, autofocus: true),
          ],
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, ''), child: const Text('Pakai bawaan')),
          TextButton(onPressed: () => Navigator.pop(context), child: const Text('Batal')),
          FilledButton(
            style: FilledButton.styleFrom(minimumSize: const Size(90, 42)),
            onPressed: () => Navigator.pop(context, controller.text),
            child: const Text('Simpan'),
          ),
        ],
      ),
    );
    controller.dispose();

    if (result == null) {
      return;
    }
    final uri = Uri.tryParse(result.trim());
    if (result.trim().isNotEmpty && (uri == null || !uri.hasScheme || !uri.scheme.startsWith('http') || uri.host.isEmpty)) {
      if (context.mounted) {
        showMessage(context, 'Alamat harus diawali http:// atau https://', error: true);
      }
      return;
    }
    await changeServer(ref, result.trim().isEmpty ? null : result);
    if (context.mounted) {
      showMessage(context, 'Server diubah ke ${AppConfig.baseUrl}');
    }
  }
}

class _GroupLabel extends StatelessWidget {
  const _GroupLabel(this.label);

  final String label;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(left: 4, bottom: AppSpacing.sm),
    child: Text(
      label.toUpperCase(),
      style: const TextStyle(color: AppColors.slate500, fontWeight: FontWeight.w800, fontSize: 11.5, letterSpacing: 0.8),
    ),
  );
}

class _MenuCard extends StatelessWidget {
  const _MenuCard({required this.children});

  final List<Widget> children;

  @override
  Widget build(BuildContext context) => Card(
    clipBehavior: Clip.antiAlias,
    child: Column(
      children: [
        for (var i = 0; i < children.length; i++) ...[if (i > 0) const Divider(indent: 64), children[i]],
      ],
    ),
  );
}

class _MenuTile extends StatelessWidget {
  const _MenuTile({required this.icon, required this.title, required this.subtitle, this.onTap, this.iconColor});

  final IconData icon;
  final String title;
  final String subtitle;
  final VoidCallback? onTap;
  final Color? iconColor;

  @override
  Widget build(BuildContext context) => ListTile(
    onTap: onTap,
    enabled: onTap != null,
    leading: Container(
      padding: const EdgeInsets.all(8),
      decoration: BoxDecoration(color: AppColors.brand50, borderRadius: BorderRadius.circular(10)),
      child: Icon(icon, color: iconColor ?? AppColors.brand600, size: 22),
    ),
    title: Text(title, style: const TextStyle(fontWeight: FontWeight.w700)),
    subtitle: Text(subtitle, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12.5)),
    trailing: const Icon(Icons.chevron_right_rounded, color: AppColors.slate400),
  );
}

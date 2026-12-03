import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/theme/app_colors.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/responsive.dart';
import '../../data/owner_providers.dart';
import 'owner_login_screen.dart';

/// Kerangka mode pemilik: tampilkan login bila belum ada sesi,
/// selain itu navigasi Ringkasan / Pesanan / Tagihan.
class OwnerShell extends ConsumerWidget {
  const OwnerShell({super.key, required this.shell});

  final StatefulNavigationShell shell;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final session = ref.watch(ownerSessionProvider);

    return switch (session) {
      AsyncData(value: final user?) => AdaptiveNavShell(
        body: shell,
        selectedIndex: shell.currentIndex,
        onSelected: (i) => shell.goBranch(i, initialLocation: i == shell.currentIndex),
        railTitle: 'Kelola Kos',
        railSubtitle: user.name,
        railFooter: OwnerMenuButton(expanded: context.screenWidth >= Breakpoints.large),
        items: const [
          NavItem(icon: Icons.space_dashboard_outlined, selectedIcon: Icons.space_dashboard_rounded, label: 'Ringkasan'),
          NavItem(icon: Icons.assignment_outlined, selectedIcon: Icons.assignment_rounded, label: 'Pesanan'),
          NavItem(icon: Icons.request_quote_outlined, selectedIcon: Icons.request_quote_rounded, label: 'Tagihan'),
        ],
      ),
      AsyncLoading() => const Scaffold(body: Center(child: CircularProgressIndicator())),
      _ => const OwnerLoginScreen(),
    };
  }
}

/// Menu akun pemilik: kembali ke mode penyewa atau keluar.
class OwnerMenuButton extends ConsumerWidget {
  const OwnerMenuButton({super.key, this.expanded = false});

  final bool expanded;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    Future<void> onSelected(String value) async {
      if (value == 'penyewa') {
        context.go('/');
        return;
      }
      final ok = await showDialog<bool>(
        context: context,
        builder: (context) => AlertDialog(
          title: const Text('Keluar dari akun pemilik?'),
          content: const Text('Token login di perangkat ini akan dicabut.'),
          actions: [
            TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('Batal')),
            FilledButton(
              style: FilledButton.styleFrom(minimumSize: const Size(90, 42), backgroundColor: AppColors.danger),
              onPressed: () => Navigator.pop(context, true),
              child: const Text('Keluar'),
            ),
          ],
        ),
      );
      if (ok == true) {
        await ref.read(ownerSessionProvider.notifier).logout();
        if (context.mounted) {
          showMessage(context, 'Anda sudah keluar.');
        }
      }
    }

    return PopupMenuButton<String>(
      tooltip: 'Akun',
      onSelected: onSelected,
      itemBuilder: (_) => const [
        PopupMenuItem(
          value: 'penyewa',
          child: ListTile(leading: Icon(Icons.storefront_outlined), title: Text('Mode penyewa'), contentPadding: EdgeInsets.zero),
        ),
        PopupMenuItem(
          value: 'keluar',
          child: ListTile(
            leading: Icon(Icons.logout_rounded, color: AppColors.danger),
            title: Text('Keluar', style: TextStyle(color: AppColors.danger)),
            contentPadding: EdgeInsets.zero,
          ),
        ),
      ],
      child: expanded
          ? const Chip(avatar: Icon(Icons.account_circle_outlined, size: 18), label: Text('Akun'))
          : const Padding(padding: EdgeInsets.all(8), child: Icon(Icons.account_circle_outlined)),
    );
  }
}

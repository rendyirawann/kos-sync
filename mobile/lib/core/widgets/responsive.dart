import 'dart:math' as math;

import 'package:flutter/material.dart';

import '../theme/app_colors.dart';
import 'common.dart';

/// Breakpoint mengikuti Material 3 window size classes.
class Breakpoints {
  const Breakpoints._();

  /// < 600: ponsel.
  static const double medium = 600;

  /// ≥ 840: tablet lanskap / desktop → navigasi samping.
  static const double expanded = 840;

  /// ≥ 1200: desktop lebar → rail diperluas dengan label.
  static const double large = 1200;

  /// Lebar konten maksimum untuk halaman daftar/grid.
  static const double content = 1280;

  /// Lebar maksimum untuk halaman baca/form agar baris tidak terlalu panjang.
  static const double reading = 760;
}

extension ResponsiveContext on BuildContext {
  double get screenWidth => MediaQuery.sizeOf(this).width;

  bool get isCompact => screenWidth < Breakpoints.medium;

  bool get isExpanded => screenWidth >= Breakpoints.expanded;
}

/// Padding horizontal yang memusatkan konten selebar [maxWidth] di layar lebar.
EdgeInsets pagePadding(BuildContext context, {double maxWidth = Breakpoints.reading, double vertical = 16, double min = 16}) {
  // Lebar yang tersedia untuk konten (sudah dikurangi navigasi samping bila ada).
  // Rail hanya dikurangkan bila halaman memang tampil di samping rail (lihat [AdaptiveNavShell]);
  // halaman layar penuh seperti detail pesanan memakai seluruh lebar layar.
  final hasRail = context.dependOnInheritedWidgetOfExactType<_NavRailScope>() != null;
  final width = MediaQuery.sizeOf(context).width - (hasRail ? navRailWidth(context) : 0);
  final horizontal = math.max(min, (width - maxWidth) / 2);
  return EdgeInsets.symmetric(horizontal: horizontal, vertical: vertical);
}

double navRailWidth(BuildContext context) => context.screenWidth >= Breakpoints.large ? 220 : 80;

/// Jumlah kolom grid kartu menurut lebar yang tersedia.
int gridColumns(double width, {double minTileWidth = 340, int max = 4}) => (width / minTileWidth).floor().clamp(1, max);

/// Pembatas lebar konten di tengah (untuk Column/Stack biasa, bukan ListView).
class ResponsiveCenter extends StatelessWidget {
  const ResponsiveCenter({super.key, required this.child, this.maxWidth = Breakpoints.reading});

  final Widget child;
  final double maxWidth;

  @override
  Widget build(BuildContext context) => Center(
    child: ConstrainedBox(
      constraints: BoxConstraints(maxWidth: maxWidth),
      child: child,
    ),
  );
}

/// Grid sederhana tanpa tinggi tetap: kartu dibagi per baris sesuai lebar,
/// tiap kartu bebas setinggi isinya (aman untuk ukuran teks besar).
class ResponsiveWrapGrid extends StatelessWidget {
  const ResponsiveWrapGrid({super.key, required this.children, this.minTileWidth = 340, this.spacing = 16, this.maxColumns = 4});

  final List<Widget> children;
  final double minTileWidth;
  final double spacing;
  final int maxColumns;

  @override
  Widget build(BuildContext context) => LayoutBuilder(
    builder: (context, constraints) {
      final columns = gridColumns(constraints.maxWidth, minTileWidth: minTileWidth, max: maxColumns);
      final tileWidth = (constraints.maxWidth - spacing * (columns - 1)) / columns;
      return Wrap(
        spacing: spacing,
        runSpacing: spacing,
        children: [for (final child in children) SizedBox(width: tileWidth, child: child)],
      );
    },
  );
}

/// Satu tujuan navigasi untuk [AdaptiveNavShell].
class NavItem {
  const NavItem({required this.icon, required this.selectedIcon, required this.label});

  final IconData icon;
  final IconData selectedIcon;
  final String label;
}

/// Kerangka navigasi adaptif: bilah bawah di ponsel/tablet potret,
/// NavigationRail di samping untuk layar ≥ 840 px (diperluas ≥ 1200 px).
class AdaptiveNavShell extends StatelessWidget {
  const AdaptiveNavShell({
    super.key,
    required this.body,
    required this.items,
    required this.selectedIndex,
    required this.onSelected,
    this.railTitle = 'Kos Sync',
    this.railSubtitle,
    this.railFooter,
  });

  final Widget body;
  final List<NavItem> items;
  final int selectedIndex;
  final ValueChanged<int> onSelected;
  final String railTitle;
  final String? railSubtitle;
  final Widget? railFooter;

  @override
  Widget build(BuildContext context) {
    if (!context.isExpanded) {
      return Scaffold(
        body: body,
        bottomNavigationBar: NavigationBar(
          selectedIndex: selectedIndex,
          onDestinationSelected: onSelected,
          destinations: [
            for (final item in items)
              NavigationDestination(icon: Icon(item.icon), selectedIcon: Icon(item.selectedIcon), label: item.label),
          ],
        ),
      );
    }

    final extended = context.screenWidth >= Breakpoints.large;
    return Scaffold(
      body: Row(
        children: [
          NavigationRail(
            extended: extended,
            minExtendedWidth: navRailWidth(context),
            backgroundColor: Colors.white,
            indicatorColor: AppColors.brand100,
            selectedIndex: selectedIndex,
            onDestinationSelected: onSelected,
            labelType: extended ? NavigationRailLabelType.none : NavigationRailLabelType.all,
            selectedIconTheme: const IconThemeData(color: AppColors.brand700),
            selectedLabelTextStyle: const TextStyle(color: AppColors.brand700, fontWeight: FontWeight.w800),
            unselectedLabelTextStyle: const TextStyle(color: AppColors.slate500, fontWeight: FontWeight.w600),
            leading: Padding(
              padding: const EdgeInsets.symmetric(vertical: 20),
              child: extended
                  ? SizedBox(
                      width: navRailWidth(context) - 32,
                      child: Row(
                        children: [
                          const KsLogo(size: 40),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(railTitle, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16)),
                                if (railSubtitle != null)
                                  Text(
                                    railSubtitle!,
                                    style: const TextStyle(color: AppColors.slate500, fontSize: 12),
                                    overflow: TextOverflow.ellipsis,
                                  ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    )
                  : const KsLogo(size: 40),
            ),
            trailing: railFooter == null
                ? null
                : Expanded(
                    child: Align(
                      alignment: Alignment.bottomCenter,
                      child: Padding(padding: const EdgeInsets.only(bottom: 20), child: railFooter),
                    ),
                  ),
            destinations: [
              for (final item in items)
                NavigationRailDestination(icon: Icon(item.icon), selectedIcon: Icon(item.selectedIcon), label: Text(item.label)),
            ],
          ),
          const VerticalDivider(width: 1, thickness: 1, color: AppColors.slate200),
          Expanded(child: _NavRailScope(child: body)),
        ],
      ),
    );
  }
}

/// Penanda bahwa turunan widget ini tampil di samping [NavigationRail].
class _NavRailScope extends InheritedWidget {
  const _NavRailScope({required super.child});

  @override
  bool updateShouldNotify(_NavRailScope oldWidget) => false;
}

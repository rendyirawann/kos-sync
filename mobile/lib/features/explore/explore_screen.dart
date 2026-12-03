import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_animate/flutter_animate.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/theme/app_colors.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/responsive.dart';
import '../../data/providers.dart';
import 'property_card.dart';

/// Tab Jelajah: hero merek, pencarian, filter jenis kos, dan daftar kos.
class ExploreScreen extends ConsumerStatefulWidget {
  const ExploreScreen({super.key});

  @override
  ConsumerState<ExploreScreen> createState() => _ExploreScreenState();
}

class _ExploreScreenState extends ConsumerState<ExploreScreen> {
  final _search = TextEditingController();
  Timer? _debounce;

  @override
  void initState() {
    super.initState();
    _search.text = ref.read(propertyFilterProvider).query;
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _search.dispose();
    super.dispose();
  }

  void _onSearch(String value) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 450), () => ref.read(propertyFilterProvider.notifier).setQuery(value));
  }

  @override
  Widget build(BuildContext context) {
    final settings = ref.watch(appSettingsProvider).value;
    final filter = ref.watch(propertyFilterProvider);
    final properties = ref.watch(propertiesProvider);
    final genders = settings?.genders ?? const [];
    // Jarak tepi adaptif: 16 px di ponsel, konten terpusat maks. 1280 px di layar lebar.
    final side = pagePadding(context, maxWidth: Breakpoints.content).left;

    return Scaffold(
      body: RefreshIndicator(
        onRefresh: () async {
          ref.invalidate(appSettingsProvider);
          try {
            ref.invalidate(propertiesProvider);
            await ref.read(propertiesProvider.future);
          } catch (_) {
            // Error sudah ditampilkan oleh ErrorView.
          }
        },
        child: CustomScrollView(
          slivers: [
            SliverToBoxAdapter(
              // Hero + kotak pencarian dalam satu Stack: kotak pencarian menumpang
              // di tepi bawah hero dan tetap bisa disentuh (masih di dalam batas Stack).
              child: Stack(
                children: [
                  Padding(
                    padding: const EdgeInsets.only(bottom: 28),
                    child: _Hero(title: settings?.heroTitle, subtitle: settings?.tagline, appName: settings?.appName, side: side),
                  ),
                  Positioned(
                    left: side,
                    right: side,
                    bottom: 0,
                    child: Material(
                      elevation: 6,
                      shadowColor: AppColors.brand950.withValues(alpha: 0.18),
                      borderRadius: BorderRadius.circular(AppSpacing.radius),
                      child: TextField(
                        controller: _search,
                        onChanged: _onSearch,
                        textInputAction: TextInputAction.search,
                        decoration: InputDecoration(
                          hintText: 'Cari nama kos, daerah, atau kota…',
                          prefixIcon: const Icon(Icons.search_rounded, color: AppColors.brand600),
                          border: OutlineInputBorder(borderRadius: BorderRadius.circular(AppSpacing.radius), borderSide: BorderSide.none),
                          enabledBorder: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(AppSpacing.radius),
                            borderSide: BorderSide.none,
                          ),
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ),
            const SliverToBoxAdapter(child: SizedBox(height: AppSpacing.lg)),
            SliverToBoxAdapter(
              child: SizedBox(
                height: 40,
                child: ListView(
                  scrollDirection: Axis.horizontal,
                  padding: EdgeInsets.symmetric(horizontal: side),
                  children: [
                    _GenderChip(label: 'Semua', selected: filter.gender == null, onTap: () => _setGender(null)),
                    for (final g in genders)
                      _GenderChip(label: g.label, selected: filter.gender == g.value, onTap: () => _setGender(g.value)),
                  ],
                ),
              ),
            ),
            const SliverToBoxAdapter(child: SizedBox(height: AppSpacing.lg)),
            ...properties.when(
              data: (items) => [
                SliverPadding(
                  padding: EdgeInsets.symmetric(horizontal: side),
                  sliver: SliverToBoxAdapter(
                    child: SectionTitle(
                      'Kos tersedia',
                      trailing: Text(
                        '${items.length} kos',
                        style: const TextStyle(color: AppColors.slate500, fontWeight: FontWeight.w600),
                      ),
                    ),
                  ),
                ),
                if (items.isEmpty)
                  const SliverToBoxAdapter(
                    child: EmptyView(
                      icon: Icons.search_off_rounded,
                      title: 'Kos tidak ditemukan',
                      message: 'Coba kata kunci lain atau hapus filter jenis kos.',
                    ),
                  )
                else
                  SliverPadding(
                    padding: EdgeInsets.fromLTRB(side, 0, side, AppSpacing.xl),
                    // 1 kolom di ponsel, 2–3 kolom di tablet/desktop.
                    sliver: SliverToBoxAdapter(
                      child: ResponsiveWrapGrid(
                        minTileWidth: 340,
                        maxColumns: 3,
                        children: [
                          for (var i = 0; i < items.length; i++)
                            PropertyCard(
                              property: items[i],
                              onTap: () => context.push('/kos/${items[i].slug}'),
                            ).animate().fadeIn(duration: 300.ms, delay: (60 * i).ms).slideY(begin: 0.06, end: 0),
                        ],
                      ),
                    ),
                  ),
              ],
              loading: () => [const SliverFillRemaining(hasScrollBody: false, child: Center(child: CircularProgressIndicator()))],
              error: (e, _) => [
                SliverFillRemaining(
                  hasScrollBody: false,
                  child: ErrorView(error: e, onRetry: () => ref.invalidate(propertiesProvider)),
                ),
              ],
            ),
            if (settings?.whatsappUrl != null)
              SliverToBoxAdapter(
                child: Padding(
                  padding: EdgeInsets.fromLTRB(side, 0, side, AppSpacing.xl),
                  child: _AskCard(onTap: () => openExternal(context, settings!.whatsappUrl)),
                ),
              ),
          ],
        ),
      ),
    );
  }

  void _setGender(String? gender) => ref.read(propertyFilterProvider.notifier).setGender(gender);
}

class _Hero extends StatelessWidget {
  const _Hero({this.title, this.subtitle, this.appName, this.side = AppSpacing.lg});

  final double side;
  final String? title;
  final String? subtitle;
  final String? appName;

  @override
  Widget build(BuildContext context) {
    final top = MediaQuery.paddingOf(context).top;
    return Container(
      padding: EdgeInsets.fromLTRB(side, top + AppSpacing.lg, side, context.isExpanded ? 72 : 52),
      decoration: const BoxDecoration(
        gradient: AppColors.heroGradient,
        borderRadius: BorderRadius.vertical(bottom: Radius.circular(28)),
      ),
      child: Stack(
        clipBehavior: Clip.none,
        children: [
          Positioned(
            right: -40,
            top: -30,
            child: Container(
              width: 160,
              height: 160,
              decoration: BoxDecoration(shape: BoxShape.circle, color: Colors.white.withValues(alpha: 0.06)),
            ),
          ),
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  const KsLogo(size: 38),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          appName ?? 'Kos Sync',
                          style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w800, fontSize: 17),
                        ),
                        Text(
                          subtitle?.isNotEmpty == true ? subtitle! : 'Sewa kamar kos online',
                          style: TextStyle(color: Colors.white.withValues(alpha: 0.75), fontSize: 12),
                        ),
                      ],
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                    decoration: BoxDecoration(color: AppColors.amber, borderRadius: BorderRadius.circular(99)),
                    child: const Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Icon(Icons.verified_rounded, size: 14, color: AppColors.ink),
                        SizedBox(width: 4),
                        Text(
                          'Resmi',
                          style: TextStyle(fontWeight: FontWeight.w800, fontSize: 12, color: AppColors.ink),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: AppSpacing.xl),
              Text(
                title?.isNotEmpty == true ? title! : 'Temukan kos nyaman, sewa tanpa ribet',
                style: TextStyle(color: Colors.white, fontSize: context.isExpanded ? 34 : 24, height: 1.25, fontWeight: FontWeight.w800),
              ).animate().fadeIn(duration: 400.ms).slideY(begin: 0.15, end: 0),
              const SizedBox(height: AppSpacing.sm),
              Text(
                'Cek kamar kosong, bandingkan fasilitas & harga, lalu ajukan sewa langsung dari HP.',
                style: TextStyle(color: Colors.white.withValues(alpha: 0.8), height: 1.5, fontSize: 13.5),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _GenderChip extends StatelessWidget {
  const _GenderChip({required this.label, required this.selected, required this.onTap});

  final String label;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(right: AppSpacing.sm),
    child: ChoiceChip(label: Text(label), selected: selected, showCheckmark: false, onSelected: (_) => onTap()),
  );
}

class _AskCard extends StatelessWidget {
  const _AskCard({required this.onTap});

  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.all(AppSpacing.lg),
    decoration: BoxDecoration(
      color: AppColors.amberSoft,
      borderRadius: BorderRadius.circular(AppSpacing.radius),
      border: Border.all(color: const Color(0xFFFDE68A)),
    ),
    child: Row(
      children: [
        const Icon(Icons.support_agent_rounded, color: Color(0xFFB45309), size: 32),
        const SizedBox(width: AppSpacing.md),
        const Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text('Masih ragu?', style: TextStyle(fontWeight: FontWeight.w800)),
              Text('Tanya pemilik kos langsung via WhatsApp.', style: TextStyle(color: AppColors.slate600, fontSize: 13)),
            ],
          ),
        ),
        IconButton.filled(
          style: IconButton.styleFrom(backgroundColor: AppColors.whatsapp),
          onPressed: onTap,
          icon: const Icon(Icons.chat_rounded, color: Colors.white),
          tooltip: 'Chat WhatsApp',
        ),
      ],
    ),
  );
}

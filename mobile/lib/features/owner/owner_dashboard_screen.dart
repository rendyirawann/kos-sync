import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/theme/app_colors.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/responsive.dart';
import '../../data/models/owner_models.dart';
import '../../data/owner_providers.dart';
import 'owner_shell.dart';
import 'owner_widgets.dart';

/// Ringkasan pemilik: KPI, grafik pendapatan, tagihan jatuh tempo.
class OwnerDashboardScreen extends ConsumerWidget {
  const OwnerDashboardScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final user = ref.watch(ownerSessionProvider).value;
    final dashboard = ref.watch(ownerDashboardProvider);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Ringkasan'),
        actions: [
          IconButton(
            tooltip: 'Muat ulang',
            onPressed: () => ref.invalidate(ownerDashboardProvider),
            icon: const Icon(Icons.refresh_rounded),
          ),
          if (!context.isExpanded) const OwnerMenuButton(),
          const SizedBox(width: 8),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: () async {
          ref.invalidate(ownerDashboardProvider);
          try {
            await ref.read(ownerDashboardProvider.future);
          } catch (_) {
            // Ditampilkan oleh ErrorView.
          }
        },
        child: dashboard.when(
          loading: () => const Center(child: CircularProgressIndicator()),
          error: (e, _) => ListView(
            children: [ErrorView(error: e, onRetry: () => ref.invalidate(ownerDashboardProvider))],
          ),
          data: (data) => ListView(
            padding: pagePadding(context, maxWidth: Breakpoints.content),
            children: [
              _Greeting(name: user?.name ?? ''),
              const SizedBox(height: AppSpacing.lg),
              _KpiGrid(kpi: data.kpi),
              const SizedBox(height: AppSpacing.lg),
              LayoutBuilder(
                builder: (context, constraints) {
                  final chart = RevenueChart(points: data.chart);
                  final due = _DueSoon(invoices: data.dueSoon, onChanged: () => ref.invalidate(ownerDashboardProvider));
                  // Layar lebar: grafik & tagihan berdampingan.
                  return constraints.maxWidth >= 980
                      ? Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Expanded(flex: 2, child: chart),
                            const SizedBox(width: AppSpacing.lg),
                            Expanded(flex: 3, child: due),
                          ],
                        )
                      : Column(
                          children: [
                            chart,
                            const SizedBox(height: AppSpacing.lg),
                            due,
                          ],
                        );
                },
              ),
              const SizedBox(height: AppSpacing.xl),
            ],
          ),
        ),
      ),
    );
  }
}

class _Greeting extends StatelessWidget {
  const _Greeting({required this.name});

  final String name;

  @override
  Widget build(BuildContext context) {
    final hour = DateTime.now().hour;
    final greet = hour < 4
        ? 'Selamat malam'
        : hour < 11
        ? 'Selamat pagi'
        : hour < 15
        ? 'Selamat siang'
        : hour < 18
        ? 'Selamat sore'
        : 'Selamat malam';
    return Container(
      padding: const EdgeInsets.all(AppSpacing.xl),
      decoration: BoxDecoration(gradient: AppColors.heroGradient, borderRadius: BorderRadius.circular(AppSpacing.radius)),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('$greet,', style: TextStyle(color: Colors.white.withValues(alpha: 0.8))),
                Text(
                  name.isEmpty ? 'Pemilik kos' : name,
                  style: const TextStyle(color: Colors.white, fontSize: 22, fontWeight: FontWeight.w800),
                ),
                const SizedBox(height: 4),
                Text(
                  'Pantau kamar, pesanan & tagihan dari mana saja.',
                  style: TextStyle(color: Colors.white.withValues(alpha: 0.75), fontSize: 13),
                ),
              ],
            ),
          ),
          if (!context.isCompact) Image.asset('assets/logo/splash_logo.png', width: 72, height: 72),
        ],
      ),
    );
  }
}

class _KpiGrid extends StatelessWidget {
  const _KpiGrid({required this.kpi});

  final OwnerKpi kpi;

  @override
  Widget build(BuildContext context) => ResponsiveWrapGrid(
    minTileWidth: 170,
    maxColumns: 4,
    spacing: 12,
    children: [
      KpiTile(icon: Icons.payments_outlined, label: 'Pendapatan bulan ini', value: Fmt.rupiah(kpi.revenue), tone: 'success'),
      KpiTile(
        icon: Icons.bed_outlined,
        label: 'Okupansi',
        value: '${kpi.occupancy}%',
        caption: '${kpi.occupied}/${kpi.rooms} kamar · ${kpi.available} kosong',
      ),
      KpiTile(
        icon: Icons.mark_email_unread_outlined,
        label: 'Pengajuan baru',
        value: '${kpi.pendingBookings}',
        caption: '${kpi.paymentReview} bukti bayar perlu dicek',
        tone: kpi.pendingBookings + kpi.paymentReview > 0 ? 'warning' : 'primary',
        onTap: () => context.go('/pemilik/pesanan'),
      ),
      KpiTile(
        icon: Icons.request_quote_outlined,
        label: 'Belum dibayar',
        value: Fmt.rupiah(kpi.unpaidAmount),
        caption: '${kpi.unpaidCount} tagihan · ${kpi.overdueCount} terlambat',
        tone: kpi.overdueCount > 0 ? 'danger' : 'info',
        onTap: () => context.go('/pemilik/tagihan'),
      ),
    ],
  );
}

class _DueSoon extends StatelessWidget {
  const _DueSoon({required this.invoices, required this.onChanged});

  final List<OwnerInvoice> invoices;
  final VoidCallback onChanged;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    children: [
      SectionTitle(
        'Jatuh tempo ≤ 3 hari',
        trailing: TextButton(onPressed: () => context.go('/pemilik/tagihan'), child: const Text('Semua tagihan')),
      ),
      if (invoices.isEmpty)
        const Card(
          child: Padding(
            padding: EdgeInsets.all(AppSpacing.xl),
            child: Row(
              children: [
                Icon(Icons.celebration_outlined, color: AppColors.success),
                SizedBox(width: 12),
                Expanded(child: Text('Tidak ada tagihan yang mendekati jatuh tempo.')),
              ],
            ),
          ),
        )
      else
        for (final invoice in invoices) ...[
          OwnerInvoiceCard(invoice: invoice, onChanged: onChanged),
          const SizedBox(height: AppSpacing.md),
        ],
    ],
  );
}

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/theme/app_theme.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/responsive.dart';
import '../../data/owner_providers.dart';
import 'owner_shell.dart';
import 'owner_widgets.dart';

const _tabs = <(String, String)>[('open', 'Belum lunas'), ('overdue', 'Terlambat'), ('payment_review', 'Cek bukti'), ('paid', 'Lunas')];

/// Tagihan bulanan: tagih via WA/pengingat, tandai lunas.
class OwnerInvoicesScreen extends ConsumerStatefulWidget {
  const OwnerInvoicesScreen({super.key});

  @override
  ConsumerState<OwnerInvoicesScreen> createState() => _OwnerInvoicesScreenState();
}

class _OwnerInvoicesScreenState extends ConsumerState<OwnerInvoicesScreen> {
  String _status = 'open';

  @override
  Widget build(BuildContext context) {
    final page = ref.watch(ownerInvoicesProvider(_status));
    final counts = page.value?.counts ?? const <String, int>{};
    final padding = pagePadding(context, maxWidth: Breakpoints.content, vertical: 0);

    return Scaffold(
      appBar: AppBar(title: const Text('Tagihan'), actions: [if (!context.isExpanded) const OwnerMenuButton(), const SizedBox(width: 8)]),
      body: Column(
        children: [
          SizedBox(
            height: 48,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: padding.copyWith(top: 4),
              children: [
                for (final (value, label) in _tabs)
                  Padding(
                    padding: const EdgeInsets.only(right: AppSpacing.sm),
                    child: ChoiceChip(
                      label: Text((counts[value] ?? 0) > 0 ? '$label (${counts[value]})' : label),
                      selected: _status == value,
                      showCheckmark: false,
                      onSelected: (_) => setState(() => _status = value),
                    ),
                  ),
              ],
            ),
          ),
          const SizedBox(height: AppSpacing.sm),
          Expanded(
            child: RefreshIndicator(
              onRefresh: () async {
                ref.invalidate(ownerInvoicesProvider(_status));
                try {
                  await ref.read(ownerInvoicesProvider(_status).future);
                } catch (_) {
                  // Ditampilkan oleh ErrorView.
                }
              },
              child: page.when(
                loading: () => const Center(child: CircularProgressIndicator()),
                error: (e, _) => ListView(
                  children: [ErrorView(error: e, onRetry: () => ref.invalidate(ownerInvoicesProvider(_status)))],
                ),
                data: (data) => data.items.isEmpty
                    ? ListView(
                        children: const [
                          EmptyView(icon: Icons.verified_outlined, title: 'Tidak ada tagihan', message: 'Semua beres untuk kategori ini.'),
                        ],
                      )
                    : ListView(
                        padding: padding.copyWith(top: AppSpacing.sm, bottom: AppSpacing.xl),
                        children: [
                          ResponsiveWrapGrid(
                            minTileWidth: 420,
                            maxColumns: 3,
                            spacing: 12,
                            children: [
                              for (final invoice in data.items)
                                OwnerInvoiceCard(
                                  invoice: invoice,
                                  onChanged: () => ref
                                    ..invalidate(ownerInvoicesProvider)
                                    ..invalidate(ownerDashboardProvider),
                                ),
                            ],
                          ),
                        ],
                      ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

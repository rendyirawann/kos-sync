import 'dart:async';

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

/// Filter status pesanan (nilai = enum BookingStatus di server).
const _filters = <(String?, String)>[
  (null, 'Semua'),
  ('pending', 'Menunggu konfirmasi'),
  ('payment_review', 'Cek pembayaran'),
  ('awaiting_payment', 'Menunggu bayar'),
  ('active', 'Aktif'),
  ('completed', 'Selesai'),
  ('rejected', 'Ditolak'),
  ('cancelled', 'Dibatalkan'),
  ('expired', 'Kedaluwarsa'),
];

/// Daftar pesanan untuk pemilik dengan filter status & pencarian.
class OwnerBookingsScreen extends ConsumerStatefulWidget {
  const OwnerBookingsScreen({super.key});

  @override
  ConsumerState<OwnerBookingsScreen> createState() => _OwnerBookingsScreenState();
}

class _OwnerBookingsScreenState extends ConsumerState<OwnerBookingsScreen> {
  String? _status = 'pending';
  String _query = '';
  Timer? _debounce;

  @override
  void dispose() {
    _debounce?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final key = (_status, _query);
    final page = ref.watch(ownerBookingsProvider(key));
    final counts = page.value?.counts ?? const <String, int>{};
    final padding = pagePadding(context, maxWidth: Breakpoints.content, vertical: 0);

    return Scaffold(
      appBar: AppBar(title: const Text('Pesanan'), actions: [if (!context.isExpanded) const OwnerMenuButton(), const SizedBox(width: 8)]),
      body: Column(
        children: [
          Padding(
            padding: padding.copyWith(top: AppSpacing.sm, bottom: AppSpacing.md),
            child: TextField(
              decoration: const InputDecoration(hintText: 'Cari kode, nama, atau nomor WA…', prefixIcon: Icon(Icons.search_rounded)),
              onChanged: (v) {
                _debounce?.cancel();
                _debounce = Timer(const Duration(milliseconds: 450), () => setState(() => _query = v.trim()));
              },
            ),
          ),
          SizedBox(
            height: 40,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: padding,
              children: [
                for (final (value, label) in _filters)
                  Padding(
                    padding: const EdgeInsets.only(right: AppSpacing.sm),
                    child: ChoiceChip(
                      label: Text(value != null && (counts[value] ?? 0) > 0 ? '$label (${counts[value]})' : label),
                      selected: _status == value,
                      showCheckmark: false,
                      onSelected: (_) => setState(() => _status = value),
                    ),
                  ),
              ],
            ),
          ),
          const SizedBox(height: AppSpacing.md),
          Expanded(
            child: RefreshIndicator(
              onRefresh: () async {
                ref.invalidate(ownerBookingsProvider(key));
                try {
                  await ref.read(ownerBookingsProvider(key).future);
                } catch (_) {
                  // Ditampilkan oleh ErrorView.
                }
              },
              child: page.when(
                loading: () => const Center(child: CircularProgressIndicator()),
                error: (e, _) => ListView(
                  children: [ErrorView(error: e, onRetry: () => ref.invalidate(ownerBookingsProvider(key)))],
                ),
                data: (data) => data.items.isEmpty
                    ? ListView(
                        children: const [
                          EmptyView(
                            icon: Icons.inbox_outlined,
                            title: 'Tidak ada pesanan',
                            message: 'Belum ada pesanan dengan filter ini.',
                          ),
                        ],
                      )
                    : ListView(
                        padding: padding.copyWith(bottom: AppSpacing.xl),
                        children: [
                          ResponsiveWrapGrid(
                            minTileWidth: 420,
                            maxColumns: 3,
                            spacing: 12,
                            children: [for (final b in data.items) _BookingCard(booking: b)],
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

class _BookingCard extends StatelessWidget {
  const _BookingCard({required this.booking});

  final OwnerBooking booking;

  @override
  Widget build(BuildContext context) => Card(
    clipBehavior: Clip.antiAlias,
    child: InkWell(
      onTap: () => context.push('/pemilik/pesanan/${booking.code}'),
      child: Padding(
        padding: const EdgeInsets.all(AppSpacing.lg),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                CircleAvatar(
                  backgroundColor: AppColors.brand50,
                  foregroundColor: AppColors.brand700,
                  child: Text(booking.customerName.isEmpty ? '?' : booking.customerName[0].toUpperCase()),
                ),
                const SizedBox(width: AppSpacing.md),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(booking.customerName, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15)),
                      Text(
                        booking.code,
                        style: const TextStyle(color: AppColors.slate500, fontSize: 12, fontFamily: 'monospace'),
                      ),
                    ],
                  ),
                ),
                StatusBadge(booking.statusLabel, tone: booking.statusColor),
              ],
            ),
            const SizedBox(height: AppSpacing.md),
            Text(
              '${booking.propertyName} · ${booking.roomTypeName} · ${booking.roomCode}',
              style: const TextStyle(color: AppColors.slate600, fontSize: 13),
            ),
            const SizedBox(height: 2),
            Text(
              'Mulai ${Fmt.tanggalSingkat(booking.startDate)} · ${booking.durationMonths} bln · ${Fmt.rupiah(booking.totalAmount)}',
              style: const TextStyle(color: AppColors.slate500, fontSize: 12.5),
            ),
          ],
        ),
      ),
    ),
  );
}

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/network/api_exception.dart';
import '../../core/theme/app_colors.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/responsive.dart';
import '../../data/models/owner_models.dart';
import '../../data/owner_providers.dart';
import 'owner_widgets.dart';

/// Detail pesanan untuk pemilik + aksi (konfirmasi, tolak, verifikasi bayar, dst).
class OwnerBookingDetailScreen extends ConsumerWidget {
  const OwnerBookingDetailScreen({super.key, required this.code});

  final String code;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final detail = ref.watch(ownerBookingProvider(code));

    return Scaffold(
      appBar: AppBar(
        title: Text(
          code,
          style: const TextStyle(fontFamily: 'monospace', fontWeight: FontWeight.w800),
        ),
      ),
      body: detail.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(ownerBookingProvider(code))),
        data: (booking) => _Body(booking: booking),
      ),
    );
  }
}

class _Body extends ConsumerStatefulWidget {
  const _Body({required this.booking});

  final OwnerBooking booking;

  @override
  ConsumerState<_Body> createState() => _BodyState();
}

class _BodyState extends ConsumerState<_Body> {
  bool _busy = false;

  OwnerBooking get b => widget.booking;

  /// Jalankan aksi lalu segarkan detail & daftar terkait.
  Future<void> _run(Future<(OwnerBooking, String)> Function() action) async {
    setState(() => _busy = true);
    try {
      final (_, message) = await action();
      ref
        ..invalidate(ownerBookingProvider(b.code))
        ..invalidate(ownerBookingsProvider)
        ..invalidate(ownerDashboardProvider);
      if (mounted) {
        showMessage(context, message);
      }
    } on ApiException catch (e) {
      if (mounted) {
        showMessage(context, e.detail, error: true);
      }
    } finally {
      if (mounted) {
        setState(() => _busy = false);
      }
    }
  }

  Future<void> _status(String action, {required String title, required String label, bool askNote = true, bool danger = false}) async {
    String? note;
    if (askNote) {
      note = await showNoteDialog(context, title: title, confirmLabel: label, destructive: danger);
      if (note == null) {
        return;
      }
    }
    await _run(() => ref.read(ownerRepositoryProvider).bookingAction(b.code, action, note: note));
  }

  Future<void> _payment(OwnerPayment p, bool verify) async {
    final note = await showNoteDialog(
      context,
      title: verify ? 'Verifikasi pembayaran?' : 'Tolak bukti pembayaran?',
      message: '${p.payerName} · ${p.method} · ${Fmt.rupiah(p.amount)}',
      confirmLabel: verify ? 'Verifikasi' : 'Tolak',
      required: !verify,
      destructive: !verify,
    );
    if (note == null) {
      return;
    }
    await _run(() => ref.read(ownerRepositoryProvider).paymentAction(b.code, p.id, verify ? 'verify' : 'reject', note: note));
  }

  @override
  Widget build(BuildContext context) {
    final summary = _SummaryCard(booking: b);
    final customer = _CustomerCard(booking: b);
    final payments = _PaymentsSection(booking: b, busy: _busy, onReview: _payment);
    final invoices = b.invoices.isEmpty
        ? const SizedBox.shrink()
        : Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const SizedBox(height: AppSpacing.lg),
              const SectionTitle('Tagihan bulanan'),
              for (final invoice in b.invoices) ...[
                OwnerInvoiceCard(invoice: invoice, onChanged: () => ref.invalidate(ownerBookingProvider(b.code))),
                const SizedBox(height: AppSpacing.md),
              ],
            ],
          );

    return ListView(
      padding: pagePadding(context, maxWidth: 1100),
      children: [
        _StatusHeader(booking: b),
        const SizedBox(height: AppSpacing.md),
        _Actions(booking: b, busy: _busy, onAction: _status),
        const SizedBox(height: AppSpacing.lg),
        LayoutBuilder(
          builder: (context, constraints) => constraints.maxWidth >= 900
              // Layar lebar: info sewa & penyewa di kiri, pembayaran & tagihan di kanan.
              ? Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(
                      child: Column(
                        children: [
                          summary,
                          const SizedBox(height: AppSpacing.lg),
                          customer,
                        ],
                      ),
                    ),
                    const SizedBox(width: AppSpacing.lg),
                    Expanded(
                      child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [payments, invoices]),
                    ),
                  ],
                )
              : Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    summary,
                    const SizedBox(height: AppSpacing.lg),
                    customer,
                    const SizedBox(height: AppSpacing.lg),
                    payments,
                    invoices,
                  ],
                ),
        ),
        const SizedBox(height: AppSpacing.xl),
      ],
    );
  }
}

class _StatusHeader extends StatelessWidget {
  const _StatusHeader({required this.booking});

  final OwnerBooking booking;

  @override
  Widget build(BuildContext context) {
    final (fg, bg) = AppColors.tone(booking.statusColor);
    return Container(
      padding: const EdgeInsets.all(AppSpacing.lg),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(AppSpacing.radius),
        border: Border.all(color: fg.withValues(alpha: 0.25)),
      ),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  booking.statusLabel,
                  style: TextStyle(color: fg, fontWeight: FontWeight.w800, fontSize: 17),
                ),
                const SizedBox(height: 2),
                Text('Diajukan ${Fmt.waktu(booking.createdAt)}', style: const TextStyle(color: AppColors.slate600, fontSize: 13)),
                if (booking.paymentDueAt != null && booking.statusValue == 'awaiting_payment')
                  Text(
                    'Batas bayar ${Fmt.waktu(booking.paymentDueAt)}',
                    style: const TextStyle(color: AppColors.danger, fontWeight: FontWeight.w700, fontSize: 13),
                  ),
              ],
            ),
          ),
          if (booking.whatsappCustomerUrl != null)
            FilledButton.icon(
              style: FilledButton.styleFrom(backgroundColor: AppColors.whatsapp, minimumSize: const Size(0, 44)),
              onPressed: () => openExternal(context, booking.whatsappCustomerUrl),
              icon: const Icon(Icons.chat_rounded, size: 18),
              label: const Text('WA penyewa'),
            ),
        ],
      ),
    );
  }
}

class _Actions extends StatelessWidget {
  const _Actions({required this.booking, required this.busy, required this.onAction});

  final OwnerBooking booking;
  final bool busy;
  final Future<void> Function(String action, {required String title, required String label, bool askNote, bool danger}) onAction;

  @override
  Widget build(BuildContext context) {
    final buttons = <Widget>[
      if (booking.can('confirm'))
        FilledButton.icon(
          onPressed: busy ? null : () => onAction('confirm', title: 'Konfirmasi pesanan?', label: 'Konfirmasi'),
          icon: const Icon(Icons.check_rounded),
          label: const Text('Konfirmasi & tahan kamar'),
        ),
      if (booking.can('complete'))
        FilledButton.icon(
          onPressed: busy ? null : () => onAction('complete', title: '', label: '', askNote: false),
          icon: const Icon(Icons.task_alt_rounded),
          label: const Text('Tandai selesai'),
        ),
      if (booking.can('reject'))
        OutlinedButton.icon(
          style: OutlinedButton.styleFrom(foregroundColor: AppColors.danger),
          onPressed: busy ? null : () => onAction('reject', title: 'Tolak pengajuan?', label: 'Tolak', danger: true),
          icon: const Icon(Icons.close_rounded),
          label: const Text('Tolak'),
        ),
      if (booking.can('cancel'))
        OutlinedButton.icon(
          style: OutlinedButton.styleFrom(foregroundColor: AppColors.danger),
          onPressed: busy ? null : () => onAction('cancel', title: 'Batalkan pesanan?', label: 'Batalkan', danger: true),
          icon: const Icon(Icons.block_rounded),
          label: const Text('Batalkan'),
        ),
    ];
    if (buttons.isEmpty) {
      return const SizedBox.shrink();
    }
    return Wrap(
      spacing: 8,
      runSpacing: 8,
      children: [for (final button in buttons) SizedBox(width: context.isCompact ? double.infinity : null, child: button)],
    );
  }
}

class _SummaryCard extends StatelessWidget {
  const _SummaryCard({required this.booking});

  final OwnerBooking booking;

  @override
  Widget build(BuildContext context) => Card(
    child: Padding(
      padding: const EdgeInsets.all(AppSpacing.lg),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text('Detail sewa', style: TextStyle(fontWeight: FontWeight.w800)),
          const SizedBox(height: AppSpacing.sm),
          InfoRow('Kos', booking.propertyName),
          InfoRow('Kamar', '${booking.roomTypeName} · ${booking.roomCode}'),
          InfoRow('Masa sewa', '${Fmt.tanggalSingkat(booking.startDate)} – ${Fmt.tanggalSingkat(booking.endDate)}'),
          InfoRow('Durasi', '${booking.durationMonths} bulan'),
          InfoRow('Harga/bulan', Fmt.rupiah(booking.monthlyPrice)),
          if (booking.deposit > 0) InfoRow('Deposit', Fmt.rupiah(booking.deposit)),
          const Divider(height: 20),
          InfoRow('Pembayaran awal', Fmt.rupiah(booking.totalAmount), bold: true, valueColor: AppColors.brand700),
          if (booking.adminNotes != null && booking.adminNotes!.isNotEmpty) InfoRow('Catatan pemilik', booking.adminNotes!),
        ],
      ),
    ),
  );
}

class _CustomerCard extends StatelessWidget {
  const _CustomerCard({required this.booking});

  final OwnerBooking booking;

  @override
  Widget build(BuildContext context) => Card(
    child: Padding(
      padding: const EdgeInsets.all(AppSpacing.lg),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text('Penyewa', style: TextStyle(fontWeight: FontWeight.w800)),
          const SizedBox(height: AppSpacing.sm),
          InfoRow('Nama', booking.customerName),
          InfoRow('WhatsApp', booking.customerPhone),
          InfoRow('Email', booking.customerEmail),
          if (booking.customerGender != null) InfoRow('Jenis kelamin', booking.customerGender == 'pria' ? 'Pria' : 'Wanita'),
          if (booking.customerOccupation?.isNotEmpty == true) InfoRow('Pekerjaan', booking.customerOccupation!),
          if (booking.notes?.isNotEmpty == true) ...[
            const SizedBox(height: AppSpacing.sm),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(AppSpacing.md),
              decoration: BoxDecoration(color: AppColors.slate100, borderRadius: BorderRadius.circular(10)),
              child: Text(
                '“${booking.notes}”',
                style: const TextStyle(color: AppColors.slate600, fontStyle: FontStyle.italic),
              ),
            ),
          ],
        ],
      ),
    ),
  );
}

class _PaymentsSection extends StatelessWidget {
  const _PaymentsSection({required this.booking, required this.busy, required this.onReview});

  final OwnerBooking booking;
  final bool busy;
  final Future<void> Function(OwnerPayment payment, bool verify) onReview;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    children: [
      const SectionTitle('Konfirmasi pembayaran'),
      if (booking.payments.isEmpty)
        const Card(
          child: Padding(
            padding: EdgeInsets.all(AppSpacing.lg),
            child: Text('Belum ada konfirmasi pembayaran dari penyewa.', style: TextStyle(color: AppColors.slate500)),
          ),
        ),
      for (final p in booking.payments) ...[
        Card(
          child: Padding(
            padding: const EdgeInsets.all(AppSpacing.lg),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text('${Fmt.rupiah(p.amount)} · ${p.method}', style: const TextStyle(fontWeight: FontWeight.w800)),
                    ),
                    StatusBadge(p.statusLabel, tone: p.statusColor),
                  ],
                ),
                const SizedBox(height: 4),
                Text(
                  '${p.invoiceNumber != null ? 'Tagihan ${p.invoiceNumber}' : 'Pembayaran awal'} · '
                  'dari ${p.payerName} · transfer ${Fmt.tanggalSingkat(p.transferredAt)}',
                  style: const TextStyle(color: AppColors.slate500, fontSize: 12.5),
                ),
                if (p.notes?.isNotEmpty == true) Text('Catatan: ${p.notes}', style: const TextStyle(fontSize: 12.5)),
                if (p.reviewNotes?.isNotEmpty == true)
                  Text('Catatan verifikasi: ${p.reviewNotes}', style: const TextStyle(fontSize: 12.5, color: AppColors.slate600)),
                if (p.proofUrl != null) ...[const SizedBox(height: AppSpacing.md), _ProofImage(url: p.proofUrl!)],
                if (p.isPending) ...[
                  const SizedBox(height: AppSpacing.md),
                  Row(
                    children: [
                      Expanded(
                        child: OutlinedButton(
                          style: OutlinedButton.styleFrom(foregroundColor: AppColors.danger, minimumSize: const Size(0, 44)),
                          onPressed: busy ? null : () => onReview(p, false),
                          child: const Text('Tolak'),
                        ),
                      ),
                      const SizedBox(width: AppSpacing.sm),
                      Expanded(
                        child: FilledButton(
                          style: FilledButton.styleFrom(minimumSize: const Size(0, 44)),
                          onPressed: busy ? null : () => onReview(p, true),
                          child: const Text('Verifikasi'),
                        ),
                      ),
                    ],
                  ),
                ],
              ],
            ),
          ),
        ),
        const SizedBox(height: AppSpacing.md),
      ],
    ],
  );
}

/// Pratinjau bukti transfer (diunduh dengan token; ketuk untuk layar penuh).
class _ProofImage extends ConsumerWidget {
  const _ProofImage({required this.url});

  final String url;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final proof = ref.watch(paymentProofProvider(url));
    return proof.when(
      loading: () => Container(
        height: 160,
        alignment: Alignment.center,
        decoration: BoxDecoration(color: AppColors.slate100, borderRadius: BorderRadius.circular(12)),
        child: const CircularProgressIndicator(),
      ),
      error: (e, _) => Text(
        'Bukti tidak dapat dimuat (${e is ApiException ? e.detail : 'format tidak didukung'}).',
        style: const TextStyle(color: AppColors.danger, fontSize: 12.5),
      ),
      data: (bytes) => InkWell(
        onTap: () => showDialog<void>(
          context: context,
          builder: (_) => Dialog(
            insetPadding: const EdgeInsets.all(16),
            child: InteractiveViewer(child: Image.memory(bytes, fit: BoxFit.contain)),
          ),
        ),
        child: ClipRRect(
          borderRadius: BorderRadius.circular(12),
          child: Image.memory(
            bytes,
            height: 180,
            width: double.infinity,
            fit: BoxFit.cover,
            errorBuilder: (_, _, _) => Container(
              height: 80,
              alignment: Alignment.center,
              color: AppColors.slate100,
              child: const Text('Bukti berupa PDF — buka dari panel web.', style: TextStyle(color: AppColors.slate500)),
            ),
          ),
        ),
      ),
    );
  }
}

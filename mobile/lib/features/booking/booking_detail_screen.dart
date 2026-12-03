import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/theme/app_colors.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/responsive.dart';
import '../../data/models/models.dart';
import '../../data/providers.dart';
import '../payment/payment_screen.dart';

/// Detail pesanan: status + petunjuk, ringkasan sewa, pembayaran, tagihan bulanan.
class BookingDetailScreen extends ConsumerWidget {
  const BookingDetailScreen({super.key, required this.code});

  final String code;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final saved = ref.watch(savedBookingsProvider);
    final entry = saved.value?.where((b) => b.code == code).firstOrNull;

    if (saved.isLoading) {
      return const Scaffold(body: Center(child: CircularProgressIndicator()));
    }
    if (entry == null) {
      return Scaffold(
        appBar: AppBar(title: Text(code)),
        body: const Center(
          child: EmptyView(
            icon: Icons.lock_outline_rounded,
            title: 'Pesanan tidak tersimpan di perangkat ini',
            message: 'Buka tab Pesanan lalu lacak dengan kode pesanan dan nomor WhatsApp Anda.',
          ),
        ),
      );
    }

    final key = (entry.code, entry.phone);
    final detail = ref.watch(bookingDetailProvider(key));

    return Scaffold(
      appBar: AppBar(
        title: const Text('Detail pesanan'),
        actions: [
          PopupMenuButton<String>(
            onSelected: (value) async {
              if (value == 'web') {
                await openExternal(context, detail.value?.webUrl);
              } else if (value == 'hapus') {
                await ref.read(savedBookingsProvider.notifier).remove(code);
                if (context.mounted) {
                  context.go('/pesanan');
                }
              }
            },
            itemBuilder: (_) => const [
              PopupMenuItem(value: 'web', child: Text('Buka di browser')),
              PopupMenuItem(value: 'hapus', child: Text('Hapus dari perangkat')),
            ],
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: () async {
          try {
            ref.invalidate(bookingDetailProvider(key));
            await ref.read(bookingDetailProvider(key).future);
          } catch (_) {
            // Error sudah ditampilkan oleh ErrorView.
          }
        },
        child: detail.when(
          loading: () => const Center(child: CircularProgressIndicator()),
          error: (e, _) => ListView(
            children: [ErrorView(error: e, onRetry: () => ref.invalidate(bookingDetailProvider(key)))],
          ),
          data: (booking) => _DetailBody(booking: booking, phone: entry.phone),
        ),
      ),
    );
  }
}

class _DetailBody extends ConsumerWidget {
  const _DetailBody({required this.booking, required this.phone});

  final Booking booking;
  final String phone;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final (fg, bg) = AppColors.tone(booking.statusColor);
    final payment = booking.latestPayment;

    Future<void> pay(PaymentTarget target) async {
      final sent = await context.push<bool>('/bayar', extra: target);
      if (sent == true) {
        ref.invalidate(bookingDetailProvider((booking.code, phone)));
      }
    }

    return ListView(
      padding: pagePadding(context),
      children: [
        Container(
          padding: const EdgeInsets.all(AppSpacing.lg),
          decoration: BoxDecoration(
            color: bg,
            borderRadius: BorderRadius.circular(AppSpacing.radius),
            border: Border.all(color: fg.withValues(alpha: 0.25)),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Icon(_statusIcon(booking.status.value), color: fg),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      booking.status.label,
                      style: TextStyle(color: fg, fontWeight: FontWeight.w800, fontSize: 17),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              Text(booking.statusHint, style: const TextStyle(color: AppColors.slate600, height: 1.5)),
              if (booking.ownerNote != null && booking.ownerNote!.isNotEmpty) ...[
                const SizedBox(height: 8),
                Text('Catatan pemilik: ${booking.ownerNote}', style: const TextStyle(fontWeight: FontWeight.w600, height: 1.4)),
              ],
              if (booking.acceptsPayment && booking.paymentDueAt != null) ...[
                const SizedBox(height: 8),
                Text(
                  'Bayar sebelum ${Fmt.waktu(booking.paymentDueAt)}',
                  style: const TextStyle(color: AppColors.danger, fontWeight: FontWeight.w700),
                ),
              ],
            ],
          ),
        ),
        const SizedBox(height: AppSpacing.lg),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(AppSpacing.lg),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text(booking.propertyName, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16)),
                    ),
                    InkWell(
                      onTap: () {
                        Clipboard.setData(ClipboardData(text: booking.code));
                        showMessage(context, 'Kode pesanan disalin.');
                      },
                      child: Row(
                        children: [
                          Text(
                            booking.code,
                            style: const TextStyle(fontFamily: 'monospace', fontWeight: FontWeight.w700, fontSize: 12.5),
                          ),
                          const SizedBox(width: 4),
                          const Icon(Icons.copy_rounded, size: 14, color: AppColors.slate400),
                        ],
                      ),
                    ),
                  ],
                ),
                Text(booking.propertyAddress, style: const TextStyle(color: AppColors.slate500, fontSize: 13)),
                const Padding(padding: EdgeInsets.symmetric(vertical: 10), child: Divider()),
                InfoRow('Kamar', '${booking.roomTypeName} · ${booking.roomCode}'),
                InfoRow('Penyewa', booking.customerName),
                InfoRow('Masa sewa', '${Fmt.tanggalSingkat(booking.startDate)} – ${Fmt.tanggalSingkat(booking.endDate)}'),
                InfoRow('Durasi', '${booking.durationMonths} bulan'),
                InfoRow('Harga per bulan', Fmt.rupiah(booking.monthlyPrice)),
                if (booking.deposit > 0) InfoRow('Deposit', Fmt.rupiah(booking.deposit)),
                const Padding(padding: EdgeInsets.symmetric(vertical: 6), child: Divider()),
                InfoRow('Total pembayaran awal', Fmt.rupiah(booking.totalAmount), bold: true, valueColor: AppColors.brand700),
              ],
            ),
          ),
        ),
        if (payment != null) ...[
          const SizedBox(height: AppSpacing.lg),
          const SectionTitle('Konfirmasi pembayaran terakhir'),
          Card(
            child: ListTile(
              leading: const Icon(Icons.receipt_rounded, color: AppColors.brand600),
              title: Text('${Fmt.rupiah(payment.amount)} · ${payment.method}', style: const TextStyle(fontWeight: FontWeight.w700)),
              subtitle: payment.reviewNotes == null || payment.reviewNotes!.isEmpty ? null : Text(payment.reviewNotes!),
              trailing: StatusBadge(payment.status.label, tone: _paymentTone(payment.status.value)),
            ),
          ),
        ],
        if (booking.invoices.isNotEmpty) ...[
          const SizedBox(height: AppSpacing.lg),
          const SectionTitle('Tagihan bulanan'),
          for (final invoice in booking.invoices) ...[
            _InvoiceTile(
              invoice: invoice,
              onPay: () => pay(PaymentTarget.invoice(invoice: invoice, phone: phone, payerName: booking.customerName)),
            ),
            const SizedBox(height: AppSpacing.sm),
          ],
        ],
        const SizedBox(height: AppSpacing.xl),
        if (booking.acceptsPayment)
          FilledButton.icon(
            onPressed: () => pay(PaymentTarget.booking(booking: booking, phone: phone)),
            icon: const Icon(Icons.upload_file_rounded),
            label: const Text('Konfirmasi pembayaran'),
          ),
        if (booking.whatsappUrl != null) ...[
          const SizedBox(height: AppSpacing.md),
          OutlinedButton.icon(
            style: OutlinedButton.styleFrom(foregroundColor: AppColors.whatsapp),
            onPressed: () => openExternal(context, booking.whatsappUrl),
            icon: const Icon(Icons.chat_rounded),
            label: const Text('Kirim detail ke pemilik via WhatsApp'),
          ),
        ],
        const SizedBox(height: AppSpacing.xl),
      ],
    );
  }

  IconData _statusIcon(String status) => switch (status) {
    'pending' => Icons.hourglass_top_rounded,
    'awaiting_payment' => Icons.payments_outlined,
    'payment_review' => Icons.fact_check_outlined,
    'active' => Icons.verified_rounded,
    'completed' => Icons.task_alt_rounded,
    _ => Icons.cancel_outlined,
  };

  String _paymentTone(String status) => switch (status) {
    'verified' => 'success',
    'rejected' => 'danger',
    _ => 'warning',
  };
}

class _InvoiceTile extends StatelessWidget {
  const _InvoiceTile({required this.invoice, required this.onPay});

  final Invoice invoice;
  final VoidCallback onPay;

  @override
  Widget build(BuildContext context) => Card(
    child: Padding(
      padding: const EdgeInsets.all(AppSpacing.md),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(color: AppColors.brand50, borderRadius: BorderRadius.circular(12)),
            child: const Icon(Icons.calendar_month_rounded, color: AppColors.brand600),
          ),
          const SizedBox(width: AppSpacing.md),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(invoice.periodLabel, style: const TextStyle(fontWeight: FontWeight.w800)),
                Text(
                  '${Fmt.rupiah(invoice.amount)} · jatuh tempo ${Fmt.tanggal(invoice.dueDate)}',
                  style: const TextStyle(color: AppColors.slate500, fontSize: 12.5),
                ),
                const SizedBox(height: 6),
                StatusBadge(invoice.statusLabel, tone: invoice.tone),
              ],
            ),
          ),
          if (invoice.canPay)
            FilledButton(
              style: FilledButton.styleFrom(minimumSize: const Size(0, 40), padding: const EdgeInsets.symmetric(horizontal: 14)),
              onPressed: onPay,
              child: const Text('Bayar'),
            ),
        ],
      ),
    ),
  );
}

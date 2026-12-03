import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/network/api_exception.dart';
import '../../core/theme/app_colors.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../core/widgets/common.dart';
import '../../data/models/owner_models.dart';
import '../../data/owner_providers.dart';
import '../../data/providers.dart';

/// Kartu angka ringkasan.
class KpiTile extends StatelessWidget {
  const KpiTile({super.key, required this.icon, required this.label, required this.value, this.caption, this.tone = 'primary', this.onTap});

  final IconData icon;
  final String label;
  final String value;
  final String? caption;
  final String tone;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final (fg, bg) = AppColors.tone(tone);
    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(AppSpacing.lg),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(10)),
                child: Icon(icon, color: fg, size: 20),
              ),
              const SizedBox(height: AppSpacing.md),
              Text(
                label,
                style: const TextStyle(color: AppColors.slate500, fontSize: 12.5, fontWeight: FontWeight.w600),
              ),
              const SizedBox(height: 2),
              FittedBox(
                fit: BoxFit.scaleDown,
                alignment: Alignment.centerLeft,
                child: Text(value, style: const TextStyle(fontSize: 21, fontWeight: FontWeight.w800)),
              ),
              // Baris keterangan selalu ada supaya tinggi kartu dalam satu baris seragam.
              Text(
                caption ?? ' ',
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(color: AppColors.slate400, fontSize: 12),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

/// Grafik batang pendapatan 6 bulan (tanpa paket tambahan).
class RevenueChart extends StatelessWidget {
  const RevenueChart({super.key, required this.points});

  final List<ChartPoint> points;

  @override
  Widget build(BuildContext context) {
    final maxValue = points.fold<int>(0, (m, p) => math.max(m, p.value));
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(AppSpacing.lg),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text('Pendapatan 6 bulan', style: TextStyle(fontWeight: FontWeight.w800)),
            const SizedBox(height: AppSpacing.lg),
            SizedBox(
              height: 160,
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  for (final p in points)
                    Expanded(
                      child: Tooltip(
                        message: Fmt.rupiah(p.value),
                        child: Padding(
                          padding: const EdgeInsets.symmetric(horizontal: 6),
                          child: Column(
                            children: [
                              // Ruang label selalu disediakan agar batang tidak meluap dari kartu.
                              SizedBox(
                                height: 16,
                                child: p.current
                                    ? FittedBox(
                                        child: Text(
                                          _short(p.value),
                                          style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: AppColors.brand700),
                                        ),
                                      )
                                    : null,
                              ),
                              const SizedBox(height: 4),
                              Expanded(
                                child: LayoutBuilder(
                                  builder: (context, box) => Align(
                                    alignment: Alignment.bottomCenter,
                                    child: AnimatedContainer(
                                      duration: const Duration(milliseconds: 400),
                                      height: maxValue == 0 ? 4 : math.max(4, box.maxHeight * p.value / maxValue),
                                      decoration: BoxDecoration(
                                        color: p.current ? AppColors.brand600 : AppColors.brand200,
                                        borderRadius: const BorderRadius.vertical(top: Radius.circular(6)),
                                      ),
                                    ),
                                  ),
                                ),
                              ),
                              const SizedBox(height: 6),
                              Text(p.label, style: const TextStyle(fontSize: 12, color: AppColors.slate500)),
                            ],
                          ),
                        ),
                      ),
                    ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  static String _short(int v) => v >= 1000000
      ? '${(v / 1000000).toStringAsFixed(v % 1000000 == 0 ? 0 : 1)} jt'
      : v >= 1000
      ? '${(v / 1000).round()} rb'
      : '$v';
}

/// Kartu tagihan untuk pemilik dengan aksi: WA, kirim pengingat, tandai lunas.
class OwnerInvoiceCard extends ConsumerWidget {
  const OwnerInvoiceCard({super.key, required this.invoice, required this.onChanged});

  final OwnerInvoice invoice;
  final VoidCallback onChanged;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    Future<void> remind() async {
      try {
        final message = await ref.read(ownerRepositoryProvider).remind(invoice.number);
        if (context.mounted) {
          showMessage(context, message);
        }
        onChanged();
      } on ApiException catch (e) {
        if (context.mounted) {
          showMessage(context, e.detail, error: true);
        }
      }
    }

    Future<void> markPaid() async {
      final done = await showMarkPaidSheet(context, ref, invoice);
      if (done) {
        onChanged();
      }
    }

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(AppSpacing.lg),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(invoice.customerName ?? '-', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15)),
                      Text(
                        '${invoice.propertyName ?? ''} · Kamar ${invoice.roomCode ?? '-'}',
                        style: const TextStyle(color: AppColors.slate500, fontSize: 12.5),
                      ),
                    ],
                  ),
                ),
                StatusBadge(invoice.statusLabel, tone: invoice.tone),
              ],
            ),
            const SizedBox(height: AppSpacing.md),
            Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(invoice.periodLabel, style: const TextStyle(fontWeight: FontWeight.w700)),
                      Text(
                        'Jatuh tempo ${Fmt.tanggal(invoice.dueDate)}',
                        style: const TextStyle(color: AppColors.slate500, fontSize: 12.5),
                      ),
                    ],
                  ),
                ),
                Text(
                  Fmt.rupiah(invoice.amount),
                  style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16, color: AppColors.brand700),
                ),
              ],
            ),
            if (invoice.isOpen) ...[
              const SizedBox(height: AppSpacing.md),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  if (invoice.whatsappReminderUrl != null)
                    _SmallButton(
                      icon: Icons.chat_rounded,
                      label: 'Ingatkan WA',
                      color: AppColors.whatsapp,
                      onPressed: () => openExternal(context, invoice.whatsappReminderUrl),
                    ),
                  _SmallButton(icon: Icons.notifications_active_outlined, label: 'Kirim pengingat', onPressed: remind),
                  if (invoice.statusValue == 'unpaid')
                    _SmallButton(icon: Icons.task_alt_rounded, label: 'Tandai lunas', filled: true, onPressed: markPaid),
                ],
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class _SmallButton extends StatelessWidget {
  const _SmallButton({required this.icon, required this.label, required this.onPressed, this.color, this.filled = false});

  final IconData icon;
  final String label;
  final VoidCallback onPressed;
  final Color? color;
  final bool filled;

  @override
  Widget build(BuildContext context) {
    final style = ButtonStyle(
      minimumSize: const WidgetStatePropertyAll(Size(0, 38)),
      padding: const WidgetStatePropertyAll(EdgeInsets.symmetric(horizontal: 12)),
      textStyle: const WidgetStatePropertyAll(TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
      foregroundColor: filled || color == null ? null : WidgetStatePropertyAll(color),
    );
    return filled
        ? FilledButton.icon(style: style, onPressed: onPressed, icon: Icon(icon, size: 18), label: Text(label))
        : OutlinedButton.icon(style: style, onPressed: onPressed, icon: Icon(icon, size: 18), label: Text(label));
  }
}

/// Lembar "Tandai lunas": pilih metode + catatan. Mengembalikan true bila berhasil.
Future<bool> showMarkPaidSheet(BuildContext context, WidgetRef ref, OwnerInvoice invoice) async {
  final methods = ref.read(appSettingsProvider).value?.paymentMethods ?? const ['Tunai', 'Transfer Bank'];
  var method = methods.contains('Tunai') ? 'Tunai' : methods.first;
  final note = TextEditingController();
  var saving = false;

  final result = await showModalBottomSheet<bool>(
    context: context,
    useRootNavigator: true,
    isScrollControlled: true,
    showDragHandle: true,
    backgroundColor: Colors.white,
    constraints: const BoxConstraints(maxWidth: 560),
    builder: (sheetContext) => StatefulBuilder(
      builder: (sheetContext, setState) => Padding(
        padding: EdgeInsets.fromLTRB(24, 0, 24, 24 + MediaQuery.viewInsetsOf(sheetContext).bottom),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text('Tandai lunas', style: Theme.of(sheetContext).textTheme.titleLarge?.copyWith(fontWeight: FontWeight.w800)),
            Text(
              '${invoice.customerName} · ${invoice.periodLabel} · ${Fmt.rupiah(invoice.amount)}',
              style: const TextStyle(color: AppColors.slate500),
            ),
            const SizedBox(height: AppSpacing.lg),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                for (final m in methods)
                  ChoiceChip(label: Text(m), selected: m == method, showCheckmark: false, onSelected: (_) => setState(() => method = m)),
              ],
            ),
            const SizedBox(height: AppSpacing.md),
            TextField(
              controller: note,
              maxLength: 255,
              decoration: const InputDecoration(labelText: 'Catatan (opsional)'),
            ),
            const SizedBox(height: AppSpacing.sm),
            FilledButton(
              onPressed: saving
                  ? null
                  : () async {
                      setState(() => saving = true);
                      try {
                        final message = await ref.read(ownerRepositoryProvider).markPaid(invoice.number, method, note: note.text.trim());
                        if (sheetContext.mounted) {
                          Navigator.pop(sheetContext, true);
                        }
                        if (context.mounted) {
                          showMessage(context, message);
                        }
                      } on ApiException catch (e) {
                        setState(() => saving = false);
                        if (context.mounted) {
                          showMessage(context, e.detail, error: true);
                        }
                      }
                    },
              child: Text(saving ? 'Menyimpan…' : 'Simpan sebagai lunas'),
            ),
          ],
        ),
      ),
    ),
  );
  note.dispose();
  return result ?? false;
}

/// Dialog catatan (alasan menolak, dsb). Mengembalikan teks, atau null bila batal.
Future<String?> showNoteDialog(
  BuildContext context, {
  required String title,
  required String confirmLabel,
  String? message,
  bool required = false,
  bool destructive = false,
}) async {
  final controller = TextEditingController();
  final formKey = GlobalKey<FormState>();
  final result = await showDialog<String>(
    context: context,
    builder: (context) => AlertDialog(
      title: Text(title),
      content: Form(
        key: formKey,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            if (message != null) ...[
              Text(message, style: const TextStyle(color: AppColors.slate600, height: 1.5)),
              const SizedBox(height: AppSpacing.md),
            ],
            SizedBox(
              width: 400,
              child: TextFormField(
                controller: controller,
                maxLines: 3,
                maxLength: 255,
                autofocus: true,
                decoration: InputDecoration(labelText: required ? 'Catatan (wajib)' : 'Catatan (opsional)', alignLabelWithHint: true),
                validator: (v) => required && (v ?? '').trim().isEmpty ? 'Catatan wajib diisi.' : null,
              ),
            ),
          ],
        ),
      ),
      actions: [
        TextButton(onPressed: () => Navigator.pop(context), child: const Text('Batal')),
        FilledButton(
          style: FilledButton.styleFrom(minimumSize: const Size(100, 42), backgroundColor: destructive ? AppColors.danger : null),
          onPressed: () {
            if (formKey.currentState!.validate()) {
              Navigator.pop(context, controller.text.trim());
            }
          },
          child: Text(confirmLabel),
        ),
      ],
    ),
  );
  controller.dispose();
  return result;
}

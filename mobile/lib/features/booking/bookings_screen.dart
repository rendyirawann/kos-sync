import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/network/api_exception.dart';
import '../../core/storage/secure_store.dart';
import '../../core/theme/app_colors.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../core/utils/validators.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/responsive.dart';
import '../../data/providers.dart';

/// Tab Pesanan: pesanan tersimpan di HP ini + lacak pesanan dengan kode & nomor WA.
class BookingsScreen extends ConsumerWidget {
  const BookingsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final saved = ref.watch(savedBookingsProvider);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Pesanan saya'),
        actions: [
          IconButton(tooltip: 'Lacak pesanan', onPressed: () => _openLookup(context), icon: const Icon(Icons.manage_search_rounded)),
        ],
      ),
      body: saved.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (e, _) => ErrorView(error: e),
        data: (items) => items.isEmpty
            ? Center(
                child: EmptyView(
                  icon: Icons.receipt_long_rounded,
                  title: 'Belum ada pesanan',
                  message:
                      'Pesanan yang Anda ajukan dari aplikasi ini akan muncul di sini. '
                      'Sudah memesan lewat website? Lacak dengan kode pesanan.',
                  action: FilledButton.icon(
                    style: FilledButton.styleFrom(minimumSize: const Size(220, 48)),
                    onPressed: () => _openLookup(context),
                    icon: const Icon(Icons.manage_search_rounded),
                    label: const Text('Lacak pesanan'),
                  ),
                ),
              )
            : ListView.separated(
                padding: pagePadding(context),
                itemCount: items.length + 1,
                separatorBuilder: (_, _) => const SizedBox(height: AppSpacing.md),
                itemBuilder: (context, i) {
                  if (i == items.length) {
                    return OutlinedButton.icon(
                      onPressed: () => _openLookup(context),
                      icon: const Icon(Icons.add_rounded),
                      label: const Text('Tambah pesanan lain'),
                    );
                  }
                  return _SavedBookingCard(booking: items[i]);
                },
              ),
      ),
    );
  }

  void _openLookup(BuildContext context) => showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    // Root navigator: sheet tampil di atas navigasi bawah, bukan di dalam tab.
    useRootNavigator: true,
    constraints: const BoxConstraints(maxWidth: 560),
    showDragHandle: true,
    backgroundColor: Colors.white,
    builder: (_) => const _LookupSheet(),
  );
}

/// Kartu pesanan tersimpan; status diambil langsung dari server.
class _SavedBookingCard extends ConsumerWidget {
  const _SavedBookingCard({required this.booking});

  final SavedBooking booking;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final detail = ref.watch(bookingDetailProvider((booking.code, booking.phone)));
    final data = detail.value;

    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: () => context.push('/pesanan/${booking.code}'),
        child: Padding(
          padding: const EdgeInsets.all(AppSpacing.lg),
          child: Row(
            children: [
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(gradient: AppColors.brandGradient, borderRadius: BorderRadius.circular(14)),
                child: const Icon(Icons.home_work_rounded, color: Colors.white),
              ),
              const SizedBox(width: AppSpacing.md),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(data?.propertyName ?? booking.propertyName, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15)),
                    const SizedBox(height: 2),
                    Text(
                      booking.code,
                      style: const TextStyle(color: AppColors.slate500, fontFamily: 'monospace', fontSize: 12.5),
                    ),
                    if (data != null)
                      Text(
                        'Kamar ${data.roomCode} · mulai ${Fmt.tanggal(data.startDate)}',
                        style: const TextStyle(color: AppColors.slate500, fontSize: 12.5),
                      ),
                    const SizedBox(height: 8),
                    switch (detail) {
                      AsyncData(:final value) => StatusBadge(value.status.label, tone: value.statusColor),
                      AsyncError() => const StatusBadge('Gagal memuat status', tone: 'danger'),
                      _ => const SizedBox(height: 22, width: 22, child: CircularProgressIndicator(strokeWidth: 2)),
                    },
                  ],
                ),
              ),
              const Icon(Icons.chevron_right_rounded, color: AppColors.slate400),
            ],
          ),
        ),
      ),
    );
  }
}

class _LookupSheet extends ConsumerStatefulWidget {
  const _LookupSheet();

  @override
  ConsumerState<_LookupSheet> createState() => _LookupSheetState();
}

class _LookupSheetState extends ConsumerState<_LookupSheet> {
  final _form = GlobalKey<FormState>();
  final _code = TextEditingController();
  final _phone = TextEditingController();
  bool _loading = false;
  String? _error;

  @override
  void dispose() {
    _code.dispose();
    _phone.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_form.currentState!.validate()) {
      return;
    }
    setState(() {
      _loading = true;
      _error = null;
    });
    final code = _code.text.trim().toUpperCase();
    final phone = _phone.text.trim();
    try {
      final booking = await ref.read(kosRepositoryProvider).lookup(code, phone);
      await ref
          .read(savedBookingsProvider.notifier)
          .save(SavedBooking(code: booking.code, phone: phone, propertyName: booking.propertyName, savedAt: DateTime.now()));
      if (mounted) {
        final router = GoRouter.of(context);
        Navigator.of(context).pop();
        router.push('/pesanan/${booking.code}');
      }
    } on ApiException catch (e) {
      setState(() => _error = e.detail);
    } finally {
      if (mounted) {
        setState(() => _loading = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) => Padding(
    padding: EdgeInsets.fromLTRB(AppSpacing.xl, 0, AppSpacing.xl, AppSpacing.xl + MediaQuery.viewInsetsOf(context).bottom),
    child: Form(
      key: _form,
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text('Lacak pesanan', style: Theme.of(context).textTheme.titleLarge?.copyWith(fontWeight: FontWeight.w800)),
          const SizedBox(height: 4),
          const Text(
            'Masukkan kode pesanan (dikirim via WhatsApp/email) dan nomor WhatsApp yang dipakai saat memesan.',
            style: TextStyle(color: AppColors.slate500, height: 1.5),
          ),
          const SizedBox(height: AppSpacing.lg),
          TextFormField(
            controller: _code,
            textCapitalization: TextCapitalization.characters,
            inputFormatters: [UpperCaseFormatter()],
            decoration: const InputDecoration(
              labelText: 'Kode pesanan',
              hintText: 'KS-261201-AB12C',
              prefixIcon: Icon(Icons.qr_code_rounded),
            ),
            validator: Validators.bookingCode,
          ),
          const SizedBox(height: AppSpacing.md),
          TextFormField(
            controller: _phone,
            keyboardType: TextInputType.phone,
            decoration: const InputDecoration(labelText: 'Nomor WhatsApp', prefixIcon: Icon(Icons.phone_iphone_rounded)),
            validator: Validators.phone,
            onFieldSubmitted: (_) => _submit(),
          ),
          if (_error != null) ...[const SizedBox(height: AppSpacing.md), Text(_error!, style: const TextStyle(color: AppColors.danger))],
          const SizedBox(height: AppSpacing.lg),
          FilledButton(onPressed: _loading ? null : _submit, child: Text(_loading ? 'Mencari…' : 'Cari pesanan')),
        ],
      ),
    ),
  );
}

/// Ubah huruf menjadi kapital saat mengetik kode pesanan.
class UpperCaseFormatter extends TextInputFormatter {
  @override
  TextEditingValue formatEditUpdate(TextEditingValue oldValue, TextEditingValue newValue) =>
      newValue.copyWith(text: newValue.text.toUpperCase());
}

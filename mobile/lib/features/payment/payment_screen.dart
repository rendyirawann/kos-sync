import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:image_picker/image_picker.dart';

import '../../core/network/api_exception.dart';
import '../../core/theme/app_colors.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/responsive.dart';
import '../../data/models/models.dart';
import '../../data/providers.dart';
import '../../data/repositories/kos_repository.dart';

/// Yang sedang dibayar: pembayaran awal pesanan atau tagihan bulanan.
class PaymentTarget {
  const PaymentTarget._({
    required this.title,
    required this.reference,
    required this.amount,
    required this.phone,
    required this.payerName,
    required this.isInvoice,
  });

  factory PaymentTarget.booking({required Booking booking, required String phone}) => PaymentTarget._(
    title: 'Pembayaran awal ${booking.propertyName}',
    reference: booking.code,
    amount: booking.totalAmount,
    phone: phone,
    payerName: booking.customerName,
    isInvoice: false,
  );

  factory PaymentTarget.invoice({required Invoice invoice, required String phone, required String payerName}) => PaymentTarget._(
    title: 'Tagihan ${invoice.periodLabel}',
    reference: invoice.number,
    amount: invoice.amount,
    phone: phone,
    payerName: payerName,
    isInvoice: true,
  );

  final String title;

  /// Kode pesanan atau nomor tagihan.
  final String reference;
  final int amount;
  final String phone;
  final String payerName;
  final bool isInvoice;
}

/// Form konfirmasi pembayaran + unggah bukti transfer.
class PaymentScreen extends ConsumerStatefulWidget {
  const PaymentScreen({super.key, required this.target});

  final PaymentTarget? target;

  @override
  ConsumerState<PaymentScreen> createState() => _PaymentScreenState();
}

class _PaymentScreenState extends ConsumerState<PaymentScreen> {
  static const int _maxProofBytes = 4 * 1024 * 1024;

  final _form = GlobalKey<FormState>();
  late final TextEditingController _payer = TextEditingController(text: widget.target?.payerName);
  late final TextEditingController _amount = TextEditingController(text: widget.target == null ? '' : '${widget.target!.amount}');
  final _notes = TextEditingController();

  String? _method;
  DateTime _transferredAt = DateUtils.dateOnly(DateTime.now());
  Uint8List? _proof;
  String? _proofName;
  bool _sending = false;
  ApiException? _serverError;

  bool get _needsProof => _method != 'Tunai';

  @override
  void dispose() {
    _payer.dispose();
    _amount.dispose();
    _notes.dispose();
    super.dispose();
  }

  Future<void> _pickProof(ImageSource source) async {
    try {
      final file = await ImagePicker().pickImage(source: source, maxWidth: 2000, imageQuality: 85);
      if (file == null) {
        return;
      }
      final bytes = await file.readAsBytes();
      if (bytes.length > _maxProofBytes) {
        if (mounted) {
          showMessage(context, 'Ukuran foto maksimal 4 MB.', error: true);
        }
        return;
      }
      final ext = file.name.contains('.') ? file.name.split('.').last.toLowerCase() : 'jpg';
      setState(() {
        _proof = bytes;
        _proofName = 'bukti.${['jpg', 'jpeg', 'png', 'webp'].contains(ext) ? ext : 'jpg'}';
      });
    } catch (_) {
      if (mounted) {
        showMessage(context, 'Tidak dapat membuka galeri/kamera.', error: true);
      }
    }
  }

  Future<void> _pickDate() async {
    final today = DateUtils.dateOnly(DateTime.now());
    final picked = await showDatePicker(
      context: context,
      initialDate: _transferredAt,
      firstDate: today.subtract(const Duration(days: 30)),
      lastDate: today,
      helpText: 'Tanggal transfer',
    );
    if (picked != null) {
      setState(() => _transferredAt = picked);
    }
  }

  Future<void> _submit(PaymentTarget target) async {
    setState(() => _serverError = null);
    if (!_form.currentState!.validate()) {
      return;
    }
    if (_needsProof && _proof == null) {
      showMessage(context, 'Unggah foto bukti transfer terlebih dahulu.', error: true);
      return;
    }

    setState(() => _sending = true);
    final input = PaymentInput(
      phone: target.phone,
      payerName: _payer.text.trim(),
      method: _method!,
      amount: int.parse(_amount.text.replaceAll(RegExp(r'[^0-9]'), '')),
      transferredAt: Fmt.isoDate(_transferredAt),
      notes: _notes.text.trim(),
      proofBytes: _proof,
      proofName: _proofName,
    );

    try {
      final repo = ref.read(kosRepositoryProvider);
      final message = target.isInvoice ? await repo.payInvoice(target.reference, input) : await repo.payBooking(target.reference, input);
      if (mounted) {
        showMessage(context, message);
        context.pop(true);
      }
    } on ApiException catch (e) {
      setState(() => _serverError = e);
      _form.currentState!.validate();
      if (mounted) {
        showMessage(context, e.detail, error: true);
      }
    } finally {
      if (mounted) {
        setState(() => _sending = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final target = widget.target;
    if (target == null) {
      return Scaffold(
        appBar: AppBar(title: const Text('Konfirmasi pembayaran')),
        body: const Center(
          child: EmptyView(
            icon: Icons.link_off_rounded,
            title: 'Data pembayaran tidak ditemukan',
            message: 'Buka kembali dari halaman detail pesanan.',
          ),
        ),
      );
    }

    final settings = ref.watch(appSettingsProvider).value;
    final methods = settings?.paymentMethods ?? const ['Transfer Bank'];

    return Scaffold(
      appBar: AppBar(title: const Text('Konfirmasi pembayaran')),
      body: Form(
        key: _form,
        child: ListView(
          padding: pagePadding(context),
          children: [
            Container(
              padding: const EdgeInsets.all(AppSpacing.lg),
              decoration: BoxDecoration(gradient: AppColors.brandGradient, borderRadius: BorderRadius.circular(AppSpacing.radius)),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    target.title,
                    style: const TextStyle(color: Colors.white70, fontWeight: FontWeight.w600),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    Fmt.rupiah(target.amount),
                    style: const TextStyle(color: Colors.white, fontSize: 28, fontWeight: FontWeight.w800),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    target.reference,
                    style: const TextStyle(color: Colors.white70, fontFamily: 'monospace'),
                  ),
                ],
              ),
            ),
            if (settings != null && settings.paymentInstructions.isNotEmpty) ...[
              const SizedBox(height: AppSpacing.lg),
              Container(
                padding: const EdgeInsets.all(AppSpacing.lg),
                decoration: BoxDecoration(
                  color: AppColors.amberSoft,
                  borderRadius: BorderRadius.circular(AppSpacing.radius),
                  border: Border.all(color: const Color(0xFFFDE68A)),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Row(
                      children: [
                        Icon(Icons.account_balance_rounded, size: 18, color: Color(0xFFB45309)),
                        SizedBox(width: 6),
                        Text('Cara pembayaran', style: TextStyle(fontWeight: FontWeight.w800)),
                      ],
                    ),
                    const SizedBox(height: 6),
                    SelectableText(settings.paymentInstructions, style: const TextStyle(height: 1.5, color: AppColors.slate600)),
                  ],
                ),
              ),
            ],
            const SizedBox(height: AppSpacing.xl),
            const SectionTitle('Metode pembayaran'),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                for (final m in methods)
                  ChoiceChip(label: Text(m), selected: _method == m, showCheckmark: false, onSelected: (_) => setState(() => _method = m)),
              ],
            ),
            if (_method == null || _serverError?.field('payment_method') != null)
              Padding(
                padding: const EdgeInsets.only(top: 6),
                child: Text(
                  _serverError?.field('payment_method') ?? 'Pilih salah satu metode.',
                  style: TextStyle(color: _serverError == null ? AppColors.slate500 : AppColors.danger, fontSize: 12),
                ),
              ),
            const SizedBox(height: AppSpacing.lg),
            TextFormField(
              controller: _payer,
              decoration: const InputDecoration(
                labelText: 'Nama pengirim / pemilik rekening',
                prefixIcon: Icon(Icons.person_outline_rounded),
              ),
              validator: (v) =>
                  _serverError?.field('payer_name') ?? ((v ?? '').trim().length < 3 ? 'Nama pengirim minimal 3 karakter.' : null),
            ),
            const SizedBox(height: AppSpacing.md),
            TextFormField(
              controller: _amount,
              keyboardType: TextInputType.number,
              inputFormatters: [FilteringTextInputFormatter.digitsOnly],
              decoration: const InputDecoration(
                labelText: 'Nominal yang dibayar',
                prefixText: 'Rp ',
                prefixIcon: Icon(Icons.payments_outlined),
              ),
              validator: (v) {
                final server = _serverError?.field('amount');
                if (server != null) {
                  return server;
                }
                final amount = int.tryParse(v ?? '') ?? 0;
                return amount < 1000 ? 'Nominal minimal Rp1.000.' : null;
              },
            ),
            const SizedBox(height: AppSpacing.md),
            InkWell(
              onTap: _pickDate,
              borderRadius: BorderRadius.circular(AppSpacing.radiusSm),
              child: InputDecorator(
                decoration: InputDecoration(
                  labelText: 'Tanggal transfer',
                  prefixIcon: const Icon(Icons.event_rounded),
                  errorText: _serverError?.field('transferred_at'),
                ),
                child: Text(Fmt.tanggal(Fmt.isoDate(_transferredAt)), style: const TextStyle(fontWeight: FontWeight.w600)),
              ),
            ),
            const SizedBox(height: AppSpacing.lg),
            SectionTitle(_needsProof ? 'Bukti transfer' : 'Bukti transfer (opsional untuk tunai)'),
            _ProofPicker(
              bytes: _proof,
              error: _serverError?.field('proof'),
              onCamera: () => _pickProof(ImageSource.camera),
              onGallery: () => _pickProof(ImageSource.gallery),
              onClear: () => setState(() {
                _proof = null;
                _proofName = null;
              }),
            ),
            const SizedBox(height: AppSpacing.md),
            TextFormField(
              controller: _notes,
              maxLines: 2,
              maxLength: 500,
              decoration: const InputDecoration(labelText: 'Catatan (opsional)', alignLabelWithHint: true),
            ),
            if (_serverError?.field('payment') != null)
              Padding(
                padding: const EdgeInsets.only(bottom: AppSpacing.md),
                child: Text(_serverError!.field('payment')!, style: const TextStyle(color: AppColors.danger)),
              ),
            FilledButton.icon(
              onPressed: _sending || _method == null ? null : () => _submit(target),
              icon: _sending
                  ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                  : const Icon(Icons.send_rounded),
              label: Text(_sending ? 'Mengirim…' : 'Kirim konfirmasi'),
            ),
            const SizedBox(height: AppSpacing.sm),
            const Text(
              'Bukti hanya dapat dilihat pemilik kos. Status diperbarui setelah diverifikasi.',
              textAlign: TextAlign.center,
              style: TextStyle(color: AppColors.slate500, fontSize: 12.5),
            ),
            const SizedBox(height: AppSpacing.xl),
          ],
        ),
      ),
    );
  }
}

class _ProofPicker extends StatelessWidget {
  const _ProofPicker({required this.bytes, required this.onCamera, required this.onGallery, required this.onClear, this.error});

  final Uint8List? bytes;
  final String? error;
  final VoidCallback onCamera;
  final VoidCallback onGallery;
  final VoidCallback onClear;

  @override
  Widget build(BuildContext context) {
    if (bytes != null) {
      return Stack(
        children: [
          ClipRRect(
            borderRadius: BorderRadius.circular(AppSpacing.radius),
            child: Image.memory(bytes!, height: 220, width: double.infinity, fit: BoxFit.cover),
          ),
          Positioned(
            right: 8,
            top: 8,
            child: IconButton.filled(
              style: IconButton.styleFrom(backgroundColor: Colors.black54),
              onPressed: onClear,
              icon: const Icon(Icons.close_rounded, color: Colors.white),
              tooltip: 'Hapus foto',
            ),
          ),
        ],
      );
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Container(
          padding: const EdgeInsets.all(AppSpacing.lg),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(AppSpacing.radius),
            border: Border.all(color: error == null ? AppColors.slate200 : AppColors.danger),
          ),
          child: Column(
            children: [
              const Icon(Icons.add_photo_alternate_outlined, size: 40, color: AppColors.brand600),
              const SizedBox(height: 6),
              const Text('Foto/tangkapan layar bukti transfer', style: TextStyle(fontWeight: FontWeight.w700)),
              const Text('JPG, PNG, atau WEBP · maks. 4 MB', style: TextStyle(color: AppColors.slate500, fontSize: 12)),
              const SizedBox(height: AppSpacing.md),
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton.icon(
                      style: OutlinedButton.styleFrom(minimumSize: const Size(0, 44)),
                      onPressed: onCamera,
                      icon: const Icon(Icons.photo_camera_outlined),
                      label: const Text('Kamera'),
                    ),
                  ),
                  const SizedBox(width: AppSpacing.sm),
                  Expanded(
                    child: FilledButton.tonalIcon(
                      style: FilledButton.styleFrom(minimumSize: const Size(0, 44)),
                      onPressed: onGallery,
                      icon: const Icon(Icons.photo_library_outlined),
                      label: const Text('Galeri'),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
        if (error != null)
          Padding(
            padding: const EdgeInsets.only(top: 6, left: 4),
            child: Text(error!, style: const TextStyle(color: AppColors.danger, fontSize: 12)),
          ),
      ],
    );
  }
}

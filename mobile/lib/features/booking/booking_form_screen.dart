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
import '../../data/models/models.dart';
import '../../data/providers.dart';

/// Form pengajuan sewa: pilih kamar, data diri, tanggal masuk, durasi.
class BookingFormScreen extends ConsumerWidget {
  const BookingFormScreen({super.key, required this.slug, this.roomTypeId});

  final String slug;
  final int? roomTypeId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final property = ref.watch(propertyDetailProvider(slug));
    final settings = ref.watch(appSettingsProvider);

    return Scaffold(
      appBar: AppBar(title: const Text('Ajukan sewa')),
      body: switch ((property, settings)) {
        (AsyncData(value: final p), AsyncData(value: final s)) => _BookingForm(property: p, settings: s, roomTypeId: roomTypeId),
        (AsyncError(:final error), _) || (_, AsyncError(:final error)) => ErrorView(
          error: error,
          onRetry: () => ref
            ..invalidate(propertyDetailProvider(slug))
            ..invalidate(appSettingsProvider),
        ),
        _ => const Center(child: CircularProgressIndicator()),
      },
    );
  }
}

class _BookingForm extends ConsumerStatefulWidget {
  const _BookingForm({required this.property, required this.settings, this.roomTypeId});

  final Property property;
  final AppSettings settings;
  final int? roomTypeId;

  @override
  ConsumerState<_BookingForm> createState() => _BookingFormState();
}

class _BookingFormState extends ConsumerState<_BookingForm> {
  final _form = GlobalKey<FormState>();
  final _name = TextEditingController();
  final _phone = TextEditingController();
  final _email = TextEditingController();
  final _occupation = TextEditingController();
  final _notes = TextEditingController();

  late RoomType _type;
  Room? _room;
  String? _gender;
  DateTime? _startDate;
  late int _duration;
  bool _agree = false;
  bool _submitting = false;
  ApiException? _serverError;

  List<RoomType> get _types => widget.property.roomTypes.where((t) => t.availableRooms.isNotEmpty).toList();

  @override
  void initState() {
    super.initState();
    _type = _types.firstWhere((t) => t.id == widget.roomTypeId, orElse: () => _types.first);
    _room = _type.availableRooms.first;
    _duration = widget.settings.minDuration;
  }

  @override
  void dispose() {
    for (final c in [_name, _phone, _email, _occupation, _notes]) {
      c.dispose();
    }
    super.dispose();
  }

  String? _server(String field) => _serverError?.field(field);

  Future<void> _pickDate() async {
    final today = DateUtils.dateOnly(DateTime.now());
    final picked = await showDatePicker(
      context: context,
      initialDate: _startDate ?? today,
      firstDate: today,
      lastDate: today.add(Duration(days: widget.settings.maxStartDaysAhead)),
      helpText: 'Tanggal mulai menempati',
    );
    if (picked != null) {
      setState(() => _startDate = picked);
    }
  }

  Future<void> _submit() async {
    setState(() => _serverError = null);
    if (!_form.currentState!.validate()) {
      return;
    }
    if (_startDate == null) {
      showMessage(context, 'Pilih tanggal mulai menempati.', error: true);
      return;
    }
    if (!_agree) {
      showMessage(context, 'Centang persetujuan peraturan kos terlebih dahulu.', error: true);
      return;
    }

    setState(() => _submitting = true);
    try {
      final (booking, message) = await ref.read(kosRepositoryProvider).submitBooking(widget.property.slug, {
        'room_id': _room!.id,
        'customer_name': _name.text.trim(),
        'customer_phone': _phone.text.trim(),
        'customer_email': _email.text.trim(),
        'customer_gender': _gender,
        'customer_occupation': _occupation.text.trim(),
        'start_date': Fmt.isoDate(_startDate!),
        'duration_months': _duration,
        'notes': _notes.text.trim(),
        'agree': true,
      });

      await ref
          .read(savedBookingsProvider.notifier)
          .save(SavedBooking(code: booking.code, phone: _phone.text.trim(), propertyName: booking.propertyName, savedAt: DateTime.now()));
      ref.invalidate(propertyDetailProvider(widget.property.slug));

      if (mounted) {
        showMessage(context, message);
        context.go('/pesanan/${booking.code}');
      }
    } on ApiException catch (e) {
      setState(() => _serverError = e);
      _form.currentState!.validate();
      if (mounted) {
        showMessage(context, e.detail, error: true);
      }
    } finally {
      if (mounted) {
        setState(() => _submitting = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final s = widget.settings;
    final price = _room?.priceMonthly ?? _type.priceMonthly;
    final total = s.amountDue(price, _duration, _type.deposit);

    return Form(
      key: _form,
      child: ListView(
        padding: pagePadding(context),
        children: [
          _Step(number: 1, title: 'Pilih kamar di ${widget.property.name}'),
          SizedBox(
            height: 44,
            child: ListView(
              scrollDirection: Axis.horizontal,
              children: [
                for (final t in _types)
                  Padding(
                    padding: const EdgeInsets.only(right: AppSpacing.sm),
                    child: ChoiceChip(
                      label: Text(t.name),
                      selected: t.id == _type.id,
                      showCheckmark: false,
                      onSelected: (_) => setState(() {
                        _type = t;
                        _room = t.availableRooms.first;
                      }),
                    ),
                  ),
              ],
            ),
          ),
          const SizedBox(height: AppSpacing.md),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              for (final room in _type.availableRooms)
                _RoomTile(room: room, selected: room.id == _room?.id, onTap: () => setState(() => _room = room)),
            ],
          ),
          if (_server('room_id') != null) _FieldError(_server('room_id')!),
          const SizedBox(height: AppSpacing.xl),
          const _Step(number: 2, title: 'Data penyewa'),
          TextFormField(
            controller: _name,
            textCapitalization: TextCapitalization.words,
            decoration: const InputDecoration(labelText: 'Nama lengkap (sesuai KTP)', prefixIcon: Icon(Icons.badge_outlined)),
            validator: (v) => _server('customer_name') ?? Validators.name(v),
          ),
          const SizedBox(height: AppSpacing.md),
          TextFormField(
            controller: _phone,
            keyboardType: TextInputType.phone,
            inputFormatters: [FilteringTextInputFormatter.allow(RegExp(r'[0-9+\- ]'))],
            decoration: const InputDecoration(
              labelText: 'Nomor WhatsApp',
              hintText: '08xxxxxxxxxx',
              prefixIcon: Icon(Icons.phone_iphone_rounded),
              helperText: 'Konfirmasi dikirim ke nomor ini.',
            ),
            validator: (v) => _server('customer_phone') ?? Validators.phone(v),
          ),
          const SizedBox(height: AppSpacing.md),
          TextFormField(
            controller: _email,
            keyboardType: TextInputType.emailAddress,
            decoration: const InputDecoration(labelText: 'Email', prefixIcon: Icon(Icons.alternate_email_rounded)),
            validator: (v) => _server('customer_email') ?? Validators.email(v),
          ),
          const SizedBox(height: AppSpacing.md),
          DropdownButtonFormField<String>(
            initialValue: _gender,
            decoration: const InputDecoration(labelText: 'Jenis kelamin (opsional)', prefixIcon: Icon(Icons.wc_rounded)),
            items: const [
              DropdownMenuItem(value: 'pria', child: Text('Pria')),
              DropdownMenuItem(value: 'wanita', child: Text('Wanita')),
            ],
            onChanged: (v) => setState(() => _gender = v),
          ),
          const SizedBox(height: AppSpacing.md),
          TextFormField(
            controller: _occupation,
            decoration: const InputDecoration(labelText: 'Pekerjaan / kampus (opsional)', prefixIcon: Icon(Icons.work_outline_rounded)),
            validator: (v) => _server('customer_occupation') ?? ((v ?? '').length > 100 ? 'Maksimal 100 karakter.' : null),
          ),
          const SizedBox(height: AppSpacing.xl),
          const _Step(number: 3, title: 'Masa sewa'),
          InkWell(
            borderRadius: BorderRadius.circular(AppSpacing.radiusSm),
            onTap: _pickDate,
            child: InputDecorator(
              decoration: InputDecoration(
                labelText: 'Tanggal mulai menempati',
                prefixIcon: const Icon(Icons.event_rounded),
                errorText: _server('start_date'),
              ),
              child: Text(
                _startDate == null ? 'Pilih tanggal' : Fmt.tanggal(Fmt.isoDate(_startDate!)),
                style: TextStyle(color: _startDate == null ? AppColors.slate400 : AppColors.ink, fontWeight: FontWeight.w600),
              ),
            ),
          ),
          const SizedBox(height: AppSpacing.md),
          Card(
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: AppSpacing.lg, vertical: AppSpacing.sm),
              child: Row(
                children: [
                  const Icon(Icons.date_range_rounded, color: AppColors.slate500),
                  const SizedBox(width: AppSpacing.md),
                  const Expanded(
                    child: Text('Durasi sewa', style: TextStyle(fontWeight: FontWeight.w600)),
                  ),
                  IconButton.outlined(
                    onPressed: _duration > s.minDuration ? () => setState(() => _duration--) : null,
                    icon: const Icon(Icons.remove_rounded),
                  ),
                  SizedBox(
                    width: 74,
                    child: Text(
                      '$_duration bulan',
                      textAlign: TextAlign.center,
                      style: const TextStyle(fontWeight: FontWeight.w800),
                    ),
                  ),
                  IconButton.outlined(
                    onPressed: _duration < s.maxDuration ? () => setState(() => _duration++) : null,
                    icon: const Icon(Icons.add_rounded),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: AppSpacing.md),
          TextFormField(
            controller: _notes,
            maxLines: 3,
            maxLength: 1000,
            decoration: const InputDecoration(labelText: 'Catatan untuk pemilik (opsional)', alignLabelWithHint: true),
          ),
          const SizedBox(height: AppSpacing.md),
          _CostSummary(
            roomLabel: '${_type.name} · ${_room?.code ?? '-'}',
            monthly: price,
            deposit: _type.deposit,
            duration: _duration,
            total: total,
            fullPayment: s.paymentScheme == 'full',
          ),
          const SizedBox(height: AppSpacing.md),
          CheckboxListTile(
            value: _agree,
            onChanged: (v) => setState(() => _agree = v ?? false),
            controlAffinity: ListTileControlAffinity.leading,
            contentPadding: EdgeInsets.zero,
            title: const Text(
              'Saya sudah membaca peraturan kos dan data yang saya isi benar.',
              style: TextStyle(fontSize: 13.5, color: AppColors.slate600),
            ),
          ),
          const SizedBox(height: AppSpacing.md),
          FilledButton.icon(
            onPressed: _submitting ? null : _submit,
            icon: _submitting
                ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                : const Icon(Icons.send_rounded),
            label: Text(_submitting ? 'Mengirim…' : 'Kirim pengajuan sewa'),
          ),
          const SizedBox(height: AppSpacing.sm),
          const Text(
            'Pemilik kos akan mengonfirmasi via WhatsApp & email. Pembayaran dilakukan setelah pengajuan disetujui.',
            textAlign: TextAlign.center,
            style: TextStyle(color: AppColors.slate500, fontSize: 12.5, height: 1.5),
          ),
          const SizedBox(height: AppSpacing.xl),
        ],
      ),
    );
  }
}

class _Step extends StatelessWidget {
  const _Step({required this.number, required this.title});

  final int number;
  final String title;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(bottom: AppSpacing.md),
    child: Row(
      children: [
        Container(
          width: 26,
          height: 26,
          alignment: Alignment.center,
          decoration: const BoxDecoration(color: AppColors.brand600, shape: BoxShape.circle),
          child: Text(
            '$number',
            style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w800, fontSize: 13),
          ),
        ),
        const SizedBox(width: 10),
        Expanded(
          child: Text(title, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15.5)),
        ),
      ],
    ),
  );
}

class _RoomTile extends StatelessWidget {
  const _RoomTile({required this.room, required this.selected, required this.onTap});

  final Room room;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => InkWell(
    onTap: onTap,
    borderRadius: BorderRadius.circular(12),
    child: AnimatedContainer(
      duration: const Duration(milliseconds: 180),
      width: 96,
      padding: const EdgeInsets.symmetric(vertical: 10),
      decoration: BoxDecoration(
        color: selected ? AppColors.brand600 : Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: selected ? AppColors.brand600 : AppColors.slate200, width: 1.4),
      ),
      child: Column(
        children: [
          Icon(Icons.door_front_door_outlined, color: selected ? Colors.white : AppColors.brand600, size: 20),
          const SizedBox(height: 4),
          Text(
            room.code,
            style: TextStyle(fontWeight: FontWeight.w800, color: selected ? Colors.white : AppColors.ink),
          ),
          if (room.floor != null && room.floor!.isNotEmpty)
            Text('Lantai ${room.floor}', style: TextStyle(fontSize: 11, color: selected ? Colors.white70 : AppColors.slate500)),
        ],
      ),
    ),
  );
}

class _CostSummary extends StatelessWidget {
  const _CostSummary({
    required this.roomLabel,
    required this.monthly,
    required this.deposit,
    required this.duration,
    required this.total,
    required this.fullPayment,
  });

  final String roomLabel;
  final int monthly;
  final int deposit;
  final int duration;
  final int total;
  final bool fullPayment;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.all(AppSpacing.lg),
    decoration: BoxDecoration(
      color: AppColors.brand50,
      borderRadius: BorderRadius.circular(AppSpacing.radius),
      border: Border.all(color: AppColors.brand100),
    ),
    child: Column(
      children: [
        InfoRow('Kamar', roomLabel),
        InfoRow('Harga per bulan', Fmt.rupiah(monthly)),
        InfoRow(fullPayment ? 'Sewa $duration bulan' : 'Sewa bulan pertama', Fmt.rupiah(fullPayment ? monthly * duration : monthly)),
        if (deposit > 0) InfoRow('Deposit (dikembalikan)', Fmt.rupiah(deposit)),
        const Padding(
          padding: EdgeInsets.symmetric(vertical: 6),
          child: Divider(color: AppColors.brand100),
        ),
        InfoRow('Total pembayaran awal', Fmt.rupiah(total), bold: true, valueColor: AppColors.brand700),
        if (!fullPayment && duration > 1)
          const Padding(
            padding: EdgeInsets.only(top: 4),
            child: Text(
              'Bulan berikutnya ditagih otomatis — pengingat dikirim sebelum jatuh tempo.',
              style: TextStyle(fontSize: 12, color: AppColors.slate500),
            ),
          ),
      ],
    ),
  );
}

class _FieldError extends StatelessWidget {
  const _FieldError(this.message);

  final String message;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(top: 6, left: 4),
    child: Text(message, style: const TextStyle(color: AppColors.danger, fontSize: 12)),
  );
}

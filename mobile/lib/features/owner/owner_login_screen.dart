import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/network/api_exception.dart';
import '../../core/theme/app_colors.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/validators.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/responsive.dart';
import '../../data/owner_providers.dart';

/// Login pemilik/pengelola kos. Layar lebar: panel merek di kiri, form di kanan.
class OwnerLoginScreen extends ConsumerStatefulWidget {
  const OwnerLoginScreen({super.key});

  @override
  ConsumerState<OwnerLoginScreen> createState() => _OwnerLoginScreenState();
}

class _OwnerLoginScreenState extends ConsumerState<OwnerLoginScreen> {
  final _form = GlobalKey<FormState>();
  final _email = TextEditingController();
  final _password = TextEditingController();
  bool _obscure = true;
  bool _loading = false;
  ApiException? _error;

  @override
  void dispose() {
    _email.dispose();
    _password.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    setState(() => _error = null);
    if (!_form.currentState!.validate()) {
      return;
    }
    setState(() => _loading = true);
    try {
      await ref.read(ownerSessionProvider.notifier).login(_email.text, _password.text);
      if (mounted) {
        showMessage(context, 'Selamat datang kembali!');
      }
    } on ApiException catch (e) {
      setState(() => _error = e);
      _form.currentState!.validate();
    } finally {
      if (mounted) {
        setState(() => _loading = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final form = _LoginForm(
      formKey: _form,
      email: _email,
      password: _password,
      obscure: _obscure,
      loading: _loading,
      error: _error,
      onToggleObscure: () => setState(() => _obscure = !_obscure),
      onSubmit: _submit,
    );

    return Scaffold(
      appBar: context.isExpanded
          ? null
          : AppBar(
              leading: IconButton(icon: const Icon(Icons.arrow_back_rounded), tooltip: 'Kembali', onPressed: () => context.go('/lainnya')),
              title: const Text('Masuk pemilik kos'),
            ),
      body: context.isExpanded
          ? Row(
              children: [
                const Expanded(child: _BrandPanel()),
                Expanded(
                  child: Center(
                    child: SingleChildScrollView(
                      padding: const EdgeInsets.all(AppSpacing.xxl),
                      child: ConstrainedBox(constraints: const BoxConstraints(maxWidth: 420), child: form),
                    ),
                  ),
                ),
              ],
            )
          : SingleChildScrollView(
              padding: pagePadding(context, maxWidth: 460, vertical: AppSpacing.xl),
              child: form,
            ),
    );
  }
}

class _LoginForm extends StatelessWidget {
  const _LoginForm({
    required this.formKey,
    required this.email,
    required this.password,
    required this.obscure,
    required this.loading,
    required this.error,
    required this.onToggleObscure,
    required this.onSubmit,
  });

  final GlobalKey<FormState> formKey;
  final TextEditingController email;
  final TextEditingController password;
  final bool obscure;
  final bool loading;
  final ApiException? error;
  final VoidCallback onToggleObscure;
  final VoidCallback onSubmit;

  @override
  Widget build(BuildContext context) => Form(
    key: formKey,
    child: AutofillGroup(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const Center(child: KsLogo(size: 64)),
          const SizedBox(height: AppSpacing.lg),
          Text(
            'Kelola Kos',
            textAlign: TextAlign.center,
            style: Theme.of(context).textTheme.headlineSmall?.copyWith(fontWeight: FontWeight.w800),
          ),
          const SizedBox(height: 4),
          const Text(
            'Masuk dengan akun pemilik/pengelola yang sama dengan panel web.',
            textAlign: TextAlign.center,
            style: TextStyle(color: AppColors.slate500, height: 1.5),
          ),
          const SizedBox(height: AppSpacing.xl),
          TextFormField(
            controller: email,
            keyboardType: TextInputType.emailAddress,
            autofillHints: const [AutofillHints.username, AutofillHints.email],
            textInputAction: TextInputAction.next,
            decoration: const InputDecoration(labelText: 'Email', prefixIcon: Icon(Icons.alternate_email_rounded)),
            validator: (v) => error?.field('email') ?? Validators.email(v),
          ),
          const SizedBox(height: AppSpacing.md),
          TextFormField(
            controller: password,
            obscureText: obscure,
            autofillHints: const [AutofillHints.password],
            onFieldSubmitted: (_) => onSubmit(),
            decoration: InputDecoration(
              labelText: 'Kata sandi',
              prefixIcon: const Icon(Icons.lock_outline_rounded),
              suffixIcon: IconButton(
                tooltip: obscure ? 'Tampilkan' : 'Sembunyikan',
                onPressed: onToggleObscure,
                icon: Icon(obscure ? Icons.visibility_outlined : Icons.visibility_off_outlined),
              ),
            ),
            validator: (v) => error?.field('password') ?? Validators.required(v, 'Kata sandi'),
          ),
          if (error != null && error!.errors.isEmpty) ...[
            const SizedBox(height: AppSpacing.md),
            Text(error!.message, style: const TextStyle(color: AppColors.danger)),
          ],
          const SizedBox(height: AppSpacing.xl),
          FilledButton.icon(
            onPressed: loading ? null : onSubmit,
            icon: loading
                ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                : const Icon(Icons.login_rounded),
            label: Text(loading ? 'Memeriksa…' : 'Masuk'),
          ),
          const SizedBox(height: AppSpacing.md),
          TextButton(onPressed: () => context.go('/'), child: const Text('Kembali ke mode penyewa')),
        ],
      ),
    ),
  );
}

class _BrandPanel extends StatelessWidget {
  const _BrandPanel();

  @override
  Widget build(BuildContext context) => Container(
    decoration: const BoxDecoration(gradient: AppColors.heroGradient),
    padding: const EdgeInsets.all(48),
    child: Column(
      mainAxisAlignment: MainAxisAlignment.center,
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Image.asset('assets/logo/splash_logo.png', width: 96, height: 96),
        const SizedBox(height: AppSpacing.xl),
        const Text(
          'Kos rapi, tagihan tertib,\ntanpa menagih langsung.',
          style: TextStyle(color: Colors.white, fontSize: 30, height: 1.25, fontWeight: FontWeight.w800),
        ),
        const SizedBox(height: AppSpacing.lg),
        for (final line in const [
          'Konfirmasi pengajuan sewa dalam satu ketukan',
          'Cek bukti transfer & verifikasi pembayaran',
          'Pengingat jatuh tempo otomatis H-3, H-1, H-0',
        ])
          Padding(
            padding: const EdgeInsets.only(bottom: 10),
            child: Row(
              children: [
                const Icon(Icons.check_circle_rounded, color: AppColors.amber, size: 20),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(line, style: TextStyle(color: Colors.white.withValues(alpha: 0.85))),
                ),
              ],
            ),
          ),
      ],
    ),
  );
}

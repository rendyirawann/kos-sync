import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'models/owner_models.dart';
import 'providers.dart';
import 'repositories/owner_repository.dart';

final ownerRepositoryProvider = Provider<OwnerRepository>((ref) => OwnerRepository(ref.watch(apiClientProvider)));

/// Sesi pemilik kos. Token disimpan terenkripsi; 401 dari server
/// (token kedaluwarsa/dicabut/akun diblokir) otomatis mengeluarkan sesi.
class OwnerSessionNotifier extends AsyncNotifier<OwnerUser?> {
  @override
  Future<OwnerUser?> build() async {
    final api = ref.watch(apiClientProvider);
    api.onUnauthorized = _expire;

    final saved = await ref.watch(secureStoreProvider).readOwnerSession();
    final token = saved?['token'] as String?;
    if (token == null) {
      return null;
    }
    api.token = token;
    return OwnerUser(name: saved?['name'] as String? ?? '', email: saved?['email'] as String? ?? '');
  }

  Future<void> login(String email, String password) async {
    final device = kIsWeb ? 'Kos Sync Web' : 'Kos Sync ${defaultTargetPlatform.name}';
    final (token, user) = await ref.read(ownerRepositoryProvider).login(email.trim(), password, device);
    ref.read(apiClientProvider).token = token;
    await ref.read(secureStoreProvider).writeOwnerSession({'token': token, 'name': user.name, 'email': user.email});
    state = AsyncData(user);
  }

  Future<void> logout() async {
    try {
      await ref.read(ownerRepositoryProvider).logout();
    } catch (_) {
      // Token mungkin sudah tidak berlaku; tetap bersihkan di perangkat.
    }
    await _clear();
  }

  void _expire() {
    if (state.value != null) {
      _clear();
    }
  }

  Future<void> _clear() async {
    ref.read(apiClientProvider).token = null;
    await ref.read(secureStoreProvider).writeOwnerSession(null);
    state = const AsyncData(null);
  }
}

final ownerSessionProvider = AsyncNotifierProvider<OwnerSessionNotifier, OwnerUser?>(OwnerSessionNotifier.new);

final ownerDashboardProvider = FutureProvider.autoDispose<OwnerDashboard>((ref) => ref.watch(ownerRepositoryProvider).dashboard());

/// Filter daftar pesanan pemilik: (status, kata kunci).
final ownerBookingsProvider = FutureProvider.autoDispose.family<OwnerPage<OwnerBooking>, (String?, String)>(
  (ref, filter) => ref.watch(ownerRepositoryProvider).bookings(status: filter.$1, query: filter.$2),
);

final ownerBookingProvider = FutureProvider.autoDispose.family<OwnerBooking, String>(
  (ref, code) => ref.watch(ownerRepositoryProvider).booking(code),
);

final ownerInvoicesProvider = FutureProvider.autoDispose.family<OwnerPage<OwnerInvoice>, String>(
  (ref, status) => ref.watch(ownerRepositoryProvider).invoices(status: status),
);

/// Bukti transfer (bytes) — di-cache selama layar terbuka.
final paymentProofProvider = FutureProvider.autoDispose.family<Uint8List, String>(
  (ref, url) => ref.watch(ownerRepositoryProvider).proof(url),
);

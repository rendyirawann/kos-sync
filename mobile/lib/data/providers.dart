import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../core/config/app_config.dart';
import '../core/network/api_client.dart';
import '../core/storage/secure_store.dart';
import 'models/models.dart';
import 'repositories/kos_repository.dart';

final secureStoreProvider = Provider<SecureStore>((ref) => const SecureStore());

final apiClientProvider = Provider<ApiClient>((ref) => ApiClient());

final kosRepositoryProvider = Provider<KosRepository>((ref) => KosRepository(ref.watch(apiClientProvider)));

/// Pengaturan publik dari server (nama, WA pemilik, cara bayar, batas durasi).
final appSettingsProvider = FutureProvider<AppSettings>((ref) => ref.watch(kosRepositoryProvider).settings());

/// Filter daftar kos di tab Jelajah.
class PropertyFilter {
  const PropertyFilter({this.query = '', this.gender});

  final String query;
  final String? gender;
}

class PropertyFilterNotifier extends Notifier<PropertyFilter> {
  @override
  PropertyFilter build() => const PropertyFilter();

  void setQuery(String query) => state = PropertyFilter(query: query.trim(), gender: state.gender);

  void setGender(String? gender) => state = PropertyFilter(query: state.query, gender: gender);
}

final propertyFilterProvider = NotifierProvider<PropertyFilterNotifier, PropertyFilter>(PropertyFilterNotifier.new);

final propertiesProvider = FutureProvider.autoDispose<List<Property>>((ref) {
  final filter = ref.watch(propertyFilterProvider);
  return ref.watch(kosRepositoryProvider).properties(query: filter.query, gender: filter.gender);
});

final propertyDetailProvider = FutureProvider.autoDispose.family<Property, String>(
  (ref, slug) => ref.watch(kosRepositoryProvider).property(slug),
);

/// Pesanan yang disimpan di perangkat ini (kode + nomor WA).
class SavedBookingsNotifier extends AsyncNotifier<List<SavedBooking>> {
  @override
  Future<List<SavedBooking>> build() => ref.watch(secureStoreProvider).readBookings();

  Future<void> save(SavedBooking booking) async {
    final current = [...(state.value ?? await future)]..removeWhere((b) => b.code == booking.code);
    final next = [booking, ...current];
    state = AsyncData(next);
    await ref.read(secureStoreProvider).writeBookings(next);
  }

  Future<void> remove(String code) async {
    final next = [...(state.value ?? await future)]..removeWhere((b) => b.code == code);
    state = AsyncData(next);
    await ref.read(secureStoreProvider).writeBookings(next);
  }

  SavedBooking? find(String code) => state.value?.where((b) => b.code == code).firstOrNull;
}

final savedBookingsProvider = AsyncNotifierProvider<SavedBookingsNotifier, List<SavedBooking>>(SavedBookingsNotifier.new);

/// Detail pesanan dari server; kunci = (kode, nomor WA).
final bookingDetailProvider = FutureProvider.autoDispose.family<Booking, (String, String)>(
  (ref, key) => ref.watch(kosRepositoryProvider).lookup(key.$1, key.$2),
);

/// Ganti alamat server lalu muat ulang data yang bergantung padanya.
Future<void> changeServer(WidgetRef ref, String? url) async {
  AppConfig.terapkan(url);
  ref.read(apiClientProvider).refreshBaseUrl();
  await ref.read(secureStoreProvider).writeBaseUrl(url?.trim());
  ref
    ..invalidate(appSettingsProvider)
    ..invalidate(propertiesProvider);
}

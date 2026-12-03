import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../features/booking/booking_detail_screen.dart';
import '../features/booking/booking_form_screen.dart';
import '../features/booking/bookings_screen.dart';
import '../features/explore/explore_screen.dart';
import '../features/explore/property_detail_screen.dart';
import '../features/more/more_screen.dart';
import '../features/payment/payment_screen.dart';
import '../features/splash/splash_screen.dart';

final _rootKey = GlobalKey<NavigatorState>();

/// Rute aplikasi. Tiga tab memakai [StatefulShellRoute] agar posisi gulir
/// tiap tab tetap terjaga saat berpindah tab.
final GoRouter appRouter = GoRouter(
  navigatorKey: _rootKey,
  initialLocation: '/splash',
  routes: [
    GoRoute(path: '/splash', builder: (_, _) => const SplashScreen()),
    StatefulShellRoute.indexedStack(
      builder: (context, state, shell) => _TabShell(shell: shell),
      branches: [
        StatefulShellBranch(
          routes: [GoRoute(path: '/', builder: (_, _) => const ExploreScreen())],
        ),
        StatefulShellBranch(
          routes: [
            GoRoute(
              path: '/pesanan',
              builder: (_, _) => const BookingsScreen(),
              routes: [
                GoRoute(
                  path: ':code',
                  parentNavigatorKey: _rootKey,
                  builder: (_, state) => BookingDetailScreen(code: state.pathParameters['code']!),
                ),
              ],
            ),
          ],
        ),
        StatefulShellBranch(
          routes: [GoRoute(path: '/lainnya', builder: (_, _) => const MoreScreen())],
        ),
      ],
    ),
    GoRoute(
      path: '/kos/:slug',
      parentNavigatorKey: _rootKey,
      builder: (_, state) => PropertyDetailScreen(slug: state.pathParameters['slug']!),
      routes: [
        GoRoute(
          path: 'sewa',
          parentNavigatorKey: _rootKey,
          builder: (_, state) =>
              BookingFormScreen(slug: state.pathParameters['slug']!, roomTypeId: int.tryParse(state.uri.queryParameters['tipe'] ?? '')),
        ),
      ],
    ),
    GoRoute(
      path: '/bayar',
      parentNavigatorKey: _rootKey,
      builder: (_, state) => PaymentScreen(target: state.extra is PaymentTarget ? state.extra! as PaymentTarget : null),
    ),
  ],
);

class _TabShell extends StatelessWidget {
  const _TabShell({required this.shell});

  final StatefulNavigationShell shell;

  @override
  Widget build(BuildContext context) => Scaffold(
    body: shell,
    bottomNavigationBar: NavigationBar(
      selectedIndex: shell.currentIndex,
      onDestinationSelected: (i) => shell.goBranch(i, initialLocation: i == shell.currentIndex),
      destinations: const [
        NavigationDestination(icon: Icon(Icons.explore_outlined), selectedIcon: Icon(Icons.explore_rounded), label: 'Jelajah'),
        NavigationDestination(icon: Icon(Icons.receipt_long_outlined), selectedIcon: Icon(Icons.receipt_long_rounded), label: 'Pesanan'),
        NavigationDestination(icon: Icon(Icons.grid_view_outlined), selectedIcon: Icon(Icons.grid_view_rounded), label: 'Lainnya'),
      ],
    ),
  );
}

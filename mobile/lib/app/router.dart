import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../core/widgets/responsive.dart';
import '../features/booking/booking_detail_screen.dart';
import '../features/booking/booking_form_screen.dart';
import '../features/booking/bookings_screen.dart';
import '../features/explore/explore_screen.dart';
import '../features/explore/property_detail_screen.dart';
import '../features/more/more_screen.dart';
import '../features/owner/owner_booking_detail_screen.dart';
import '../features/owner/owner_bookings_screen.dart';
import '../features/owner/owner_dashboard_screen.dart';
import '../features/owner/owner_invoices_screen.dart';
import '../features/owner/owner_shell.dart';
import '../features/payment/payment_screen.dart';
import '../features/splash/splash_screen.dart';

final _rootKey = GlobalKey<NavigatorState>();

/// Rute aplikasi.
/// - Mode penyewa: tab Jelajah, Pesanan, Lainnya.
/// - Mode pemilik (`/pemilik`): Ringkasan, Pesanan, Tagihan — wajib login.
/// [StatefulShellRoute] menjaga posisi gulir tiap tab saat berpindah tab.
final GoRouter appRouter = GoRouter(
  navigatorKey: _rootKey,
  initialLocation: '/splash',
  routes: [
    GoRoute(path: '/splash', builder: (_, _) => const SplashScreen()),
    StatefulShellRoute.indexedStack(
      builder: (context, state, shell) => _TenantShell(shell: shell),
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
    StatefulShellRoute.indexedStack(
      builder: (context, state, shell) => OwnerShell(shell: shell),
      branches: [
        StatefulShellBranch(
          routes: [GoRoute(path: '/pemilik', builder: (_, _) => const OwnerDashboardScreen())],
        ),
        StatefulShellBranch(
          routes: [
            GoRoute(
              path: '/pemilik/pesanan',
              builder: (_, _) => const OwnerBookingsScreen(),
              routes: [
                GoRoute(
                  path: ':code',
                  parentNavigatorKey: _rootKey,
                  builder: (_, state) => OwnerBookingDetailScreen(code: state.pathParameters['code']!),
                ),
              ],
            ),
          ],
        ),
        StatefulShellBranch(
          routes: [GoRoute(path: '/pemilik/tagihan', builder: (_, _) => const OwnerInvoicesScreen())],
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

class _TenantShell extends StatelessWidget {
  const _TenantShell({required this.shell});

  final StatefulNavigationShell shell;

  @override
  Widget build(BuildContext context) => AdaptiveNavShell(
    body: shell,
    selectedIndex: shell.currentIndex,
    onSelected: (i) => shell.goBranch(i, initialLocation: i == shell.currentIndex),
    railSubtitle: 'Sewa kamar kos online',
    items: const [
      NavItem(icon: Icons.explore_outlined, selectedIcon: Icons.explore_rounded, label: 'Jelajah'),
      NavItem(icon: Icons.receipt_long_outlined, selectedIcon: Icons.receipt_long_rounded, label: 'Pesanan'),
      NavItem(icon: Icons.grid_view_outlined, selectedIcon: Icons.grid_view_rounded, label: 'Lainnya'),
    ],
  );
}

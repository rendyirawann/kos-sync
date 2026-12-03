import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:kos_sync_mobile/core/config/app_config.dart';
import 'package:kos_sync_mobile/core/theme/app_theme.dart';
import 'package:kos_sync_mobile/core/utils/formatters.dart';
import 'package:kos_sync_mobile/core/utils/validators.dart';
import 'package:kos_sync_mobile/core/widgets/responsive.dart';
import 'package:kos_sync_mobile/data/models/models.dart';
import 'package:kos_sync_mobile/data/models/owner_models.dart';
import 'package:kos_sync_mobile/features/explore/property_card.dart';

Map<String, dynamic> _propertyJson() => {
  'id': 1,
  'slug': 'kos-melati',
  'name': 'Kos Melati',
  'gender': {'value': 'putri', 'label': 'Kos Putri'},
  'tagline': 'Dekat kampus',
  'address': 'Jl. Melati 12',
  'city': 'Malang',
  'full_address': 'Jl. Melati 12, Malang',
  'cover_url': null,
  'facilities': [
    {'id': 1, 'name': 'WiFi', 'icon': 'wifi'},
  ],
  'min_price': 750000,
  'rooms_count': 7,
  'available_rooms': 4,
  'web_url': 'http://127.0.0.1:8881/kos/kos-melati',
};

void main() {
  setUpAll(() => initializeDateFormatting('id_ID'));

  group('Validators (cermin aturan server)', () {
    test('nomor WhatsApp Indonesia', () {
      expect(Validators.phone('081234567890'), isNull);
      expect(Validators.phone('+6281234567890'), isNull);
      expect(Validators.phone('021555'), isNotNull);
      expect(Validators.phone(''), isNotNull);
    });

    test('nama hanya huruf', () {
      expect(Validators.name("Siti Nur'aini"), isNull);
      expect(Validators.name('Ab'), isNotNull);
      expect(Validators.name('<script>'), isNotNull);
    });

    test('kode pesanan', () {
      expect(Validators.bookingCode('ks-261201-ab12c'), isNull);
      expect(Validators.bookingCode('KS-1'), isNotNull);
    });
  });

  test('format rupiah & tanggal', () {
    expect(Fmt.rupiah(1500000), 'Rp1.500.000');
    expect(Fmt.tanggal('2027-01-05'), '5 Januari 2027');
  });

  test('URL foto /storage diarahkan ke server yang dipakai aplikasi', () {
    AppConfig.terapkan('http://10.0.2.2:8881/');
    expect(AppConfig.baseUrl, 'http://10.0.2.2:8881');
    expect(AppConfig.apiUrl, 'http://10.0.2.2:8881/api/v1');
    expect(AppConfig.media('http://127.0.0.1:8881/storage/kos/1/a.jpg'), 'http://10.0.2.2:8881/storage/kos/1/a.jpg');
    expect(AppConfig.media('https://cdn.example.test/a.jpg'), 'https://cdn.example.test/a.jpg');
  });

  test('model memparsing respons API & menghitung pembayaran awal', () {
    final property = Property.fromJson(_propertyJson());
    expect(property.gender.label, 'Kos Putri');
    expect(property.facilities.single.icon, 'wifi');

    final settings = AppSettings.fromJson({'payment_scheme': 'first_month', 'min_duration_months': 1, 'max_duration_months': 12});
    expect(settings.amountDue(750000, 6, 200000), 950000);
    expect(AppSettings.fromJson({'payment_scheme': 'full'}).amountDue(750000, 6, 200000), 4700000);
  });

  testWidgets('kartu kos menampilkan nama, sisa kamar, dan harga', (tester) async {
    var tapped = false;
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light,
        home: Scaffold(
          body: SingleChildScrollView(
            child: PropertyCard(property: Property.fromJson(_propertyJson()), onTap: () => tapped = true),
          ),
        ),
      ),
    );

    expect(find.text('Kos Melati'), findsOneWidget);
    expect(find.text('4 kamar tersedia'), findsOneWidget);
    expect(find.textContaining('Rp750.000'), findsOneWidget);

    await tester.tap(find.text('Kos Melati'));
    expect(tapped, isTrue);
  });

  test('jumlah kolom grid menyesuaikan lebar layar', () {
    expect(gridColumns(380), 1);
    expect(gridColumns(760), 2);
    expect(gridColumns(1240, max: 3), 3);
  });

  testWidgets('navigasi: bilah bawah di ponsel, rail samping di layar lebar', (tester) async {
    Widget shell() => MaterialApp(
      theme: AppTheme.light,
      home: AdaptiveNavShell(
        body: const SizedBox(),
        selectedIndex: 0,
        onSelected: (_) {},
        items: const [
          NavItem(icon: Icons.explore_outlined, selectedIcon: Icons.explore, label: 'Jelajah'),
          NavItem(icon: Icons.receipt_long_outlined, selectedIcon: Icons.receipt_long, label: 'Pesanan'),
        ],
      ),
    );

    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.reset);

    tester.view.physicalSize = const Size(400, 800);
    await tester.pumpWidget(shell());
    expect(find.byType(NavigationBar), findsOneWidget);
    expect(find.byType(NavigationRail), findsNothing);

    tester.view.physicalSize = const Size(1280, 800);
    await tester.pumpWidget(shell());
    await tester.pumpAndSettle();
    expect(find.byType(NavigationRail), findsOneWidget);
    expect(find.byType(NavigationBar), findsNothing);
  });

  test('model pemilik: aksi pesanan & tagihan dari API', () {
    final booking = OwnerBooking.fromJson({
      'code': 'KS-261201-AB12C',
      'status': {'value': 'pending', 'label': 'Menunggu Konfirmasi', 'color': 'warning'},
      'customer': {'name': 'Rani', 'phone': '6281299990001', 'email': 'rani@example.test'},
      'actions': {'confirm': true, 'reject': true, 'cancel': false, 'complete': false},
      'payments': [
        {
          'id': 3,
          'amount': 500000,
          'method': 'QRIS',
          'status': {'label': 'Menunggu', 'color': 'warning'},
          'is_pending': true,
        },
      ],
      'invoices': [],
    });
    expect(booking.can('confirm'), isTrue);
    expect(booking.can('complete'), isFalse);
    expect(booking.payments.single.isPending, isTrue);

    final dashboard = OwnerDashboard.fromJson({
      'kpi': {'revenue': 1500000, 'occupancy': 75, 'overdue_count': 2},
      'chart': [
        {'label': 'Des', 'value': 1500000, 'current': true},
      ],
      'due_soon': [],
    });
    expect(dashboard.kpi.occupancy, 75);
    expect(dashboard.chart.single.current, isTrue);
  });
}

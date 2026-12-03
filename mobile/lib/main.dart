import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:intl/intl.dart';

import 'app/router.dart';
import 'core/config/app_config.dart';
import 'core/storage/secure_store.dart';
import 'core/theme/app_theme.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  Intl.defaultLocale = 'id_ID';
  await initializeDateFormatting('id_ID');

  // Alamat server yang pernah disimpan pengguna dipakai sebelum request pertama.
  AppConfig.terapkan(await const SecureStore().readBaseUrl());

  // Retry otomatis Riverpod dimatikan: error ditampilkan dengan tombol "Coba lagi".
  runApp(ProviderScope(retry: (_, _) => null, child: const KosSyncApp()));
}

class KosSyncApp extends StatelessWidget {
  const KosSyncApp({super.key});

  @override
  Widget build(BuildContext context) => MaterialApp.router(
    title: 'Kos Sync',
    debugShowCheckedModeBanner: false,
    theme: AppTheme.light,
    routerConfig: appRouter,
    locale: const Locale('id', 'ID'),
    supportedLocales: const [Locale('id', 'ID'), Locale('en')],
    localizationsDelegates: GlobalMaterialLocalizations.delegates,
    // Di tablet/browser lebar, tampilan dibatasi selebar ponsel besar agar tetap proporsional.
    builder: (context, child) => ColoredBox(
      color: const Color(0xFFE2E8F0),
      child: Center(
        child: ConstrainedBox(constraints: const BoxConstraints(maxWidth: 560), child: child),
      ),
    ),
  );
}

import '../../core/config/app_config.dart';

/// Model data dari API `/api/v1`. Semua parser toleran terhadap field kosong
/// supaya perubahan kecil di server tidak membuat aplikasi crash.

int _int(Object? v) => v is num ? v.toInt() : int.tryParse('${v ?? ''}') ?? 0;

String _str(Object? v) => v?.toString() ?? '';

List<Map<String, dynamic>> _list(Object? v) => v is List ? v.whereType<Map>().map((e) => e.cast<String, dynamic>()).toList() : const [];

Map<String, dynamic> _map(Object? v) => v is Map ? v.cast<String, dynamic>() : const {};

/// Pasangan nilai + label (enum dari server).
class Labeled {
  const Labeled(this.value, this.label);

  factory Labeled.fromJson(Object? json) {
    final m = _map(json);
    return Labeled(_str(m['value']), _str(m['label']));
  }

  final String value;
  final String label;
}

class AppSettings {
  const AppSettings({
    required this.appName,
    required this.tagline,
    required this.heroTitle,
    required this.heroSubtitle,
    required this.whatsappUrl,
    required this.paymentInstructions,
    required this.paymentMethods,
    required this.paymentScheme,
    required this.minDuration,
    required this.maxDuration,
    required this.maxStartDaysAhead,
    required this.genders,
    required this.ownerPanelUrl,
  });

  factory AppSettings.fromJson(Map<String, dynamic> j) => AppSettings(
    appName: _str(j['app_name']).isEmpty ? 'Kos Sync' : _str(j['app_name']),
    tagline: _str(j['tagline']),
    heroTitle: _str(j['hero_title']),
    heroSubtitle: _str(j['hero_subtitle']),
    whatsappUrl: j['whatsapp_url'] as String?,
    paymentInstructions: _str(j['payment_instructions']),
    paymentMethods: (j['payment_methods'] as List? ?? const []).map((e) => e.toString()).toList(),
    paymentScheme: _str(j['payment_scheme']),
    minDuration: _int(j['min_duration_months']).clamp(1, 60),
    maxDuration: _int(j['max_duration_months']).clamp(1, 60),
    maxStartDaysAhead: _int(j['max_start_days_ahead']).clamp(1, 365),
    genders: _list(j['genders']).map(Labeled.fromJson).toList(),
    ownerPanelUrl: _str(j['owner_panel_url']),
  );

  final String appName;
  final String tagline;
  final String heroTitle;
  final String heroSubtitle;
  final String? whatsappUrl;
  final String paymentInstructions;
  final List<String> paymentMethods;

  /// `first_month` = bayar bulan pertama + deposit, `full` = lunas seluruh durasi.
  final String paymentScheme;
  final int minDuration;
  final int maxDuration;
  final int maxStartDaysAhead;
  final List<Labeled> genders;
  final String ownerPanelUrl;

  /// Perkiraan pembayaran awal — rumus sama dengan BookingService::amountDue().
  int amountDue(int monthly, int duration, int deposit) => monthly * (paymentScheme == 'full' ? duration : 1) + deposit;
}

class Facility {
  const Facility({required this.id, required this.name, required this.icon});

  factory Facility.fromJson(Map<String, dynamic> j) => Facility(id: _int(j['id']), name: _str(j['name']), icon: _str(j['icon']));

  final int id;
  final String name;
  final String icon;
}

class Photo {
  const Photo({required this.url, this.caption});

  factory Photo.fromJson(Map<String, dynamic> j) => Photo(url: AppConfig.media(_str(j['url'])), caption: j['caption'] as String?);

  final String url;
  final String? caption;
}

class Room {
  const Room({required this.id, required this.code, required this.floor, required this.priceMonthly});

  factory Room.fromJson(Map<String, dynamic> j) =>
      Room(id: _int(j['id']), code: _str(j['code']), floor: j['floor']?.toString(), priceMonthly: _int(j['price_monthly']));

  final int id;
  final String code;
  final String? floor;
  final int priceMonthly;
}

class RoomType {
  const RoomType({
    required this.id,
    required this.name,
    required this.description,
    required this.size,
    required this.capacity,
    required this.priceMonthly,
    required this.deposit,
    required this.roomsCount,
    required this.facilities,
    required this.images,
    required this.availableRooms,
  });

  factory RoomType.fromJson(Map<String, dynamic> j) => RoomType(
    id: _int(j['id']),
    name: _str(j['name']),
    description: _str(j['description']),
    size: j['size'] as String?,
    capacity: _int(j['capacity']),
    priceMonthly: _int(j['price_monthly']),
    deposit: _int(j['deposit']),
    roomsCount: _int(j['rooms_count']),
    facilities: _list(j['facilities']).map(Facility.fromJson).toList(),
    images: _list(j['images']).map(Photo.fromJson).toList(),
    availableRooms: _list(j['available_rooms']).map(Room.fromJson).toList(),
  );

  final int id;
  final String name;
  final String description;
  final String? size;
  final int capacity;
  final int priceMonthly;
  final int deposit;
  final int roomsCount;
  final List<Facility> facilities;
  final List<Photo> images;
  final List<Room> availableRooms;
}

class Property {
  const Property({
    required this.id,
    required this.slug,
    required this.name,
    required this.gender,
    required this.tagline,
    required this.address,
    required this.city,
    required this.fullAddress,
    required this.coverUrl,
    required this.images,
    required this.facilities,
    required this.minPrice,
    required this.roomsCount,
    required this.availableRooms,
    required this.webUrl,
    this.description = '',
    this.rules = const [],
    this.mapsUrl,
    this.whatsappUrl,
    this.roomTypes = const [],
  });

  factory Property.fromJson(Map<String, dynamic> j) {
    final cover = j['cover_url'] as String?;
    return Property(
      id: _int(j['id']),
      slug: _str(j['slug']),
      name: _str(j['name']),
      gender: Labeled.fromJson(j['gender']),
      tagline: _str(j['tagline']),
      address: _str(j['address']),
      city: _str(j['city']),
      fullAddress: _str(j['full_address']),
      coverUrl: cover == null ? null : AppConfig.media(cover),
      images: _list(j['images']).map(Photo.fromJson).toList(),
      facilities: _list(j['facilities']).map(Facility.fromJson).toList(),
      minPrice: j['min_price'] == null ? null : _int(j['min_price']),
      roomsCount: _int(j['rooms_count']),
      availableRooms: _int(j['available_rooms']),
      webUrl: _str(j['web_url']),
      description: _str(j['description']),
      rules: (j['rules'] as List? ?? const []).map((e) => e.toString()).toList(),
      mapsUrl: j['maps_url'] as String?,
      whatsappUrl: j['whatsapp_url'] as String?,
      roomTypes: _list(j['room_types']).map(RoomType.fromJson).toList(),
    );
  }

  final int id;
  final String slug;
  final String name;
  final Labeled gender;
  final String tagline;
  final String address;
  final String city;
  final String fullAddress;
  final String? coverUrl;
  final List<Photo> images;
  final List<Facility> facilities;
  final int? minPrice;
  final int roomsCount;
  final int availableRooms;
  final String webUrl;
  final String description;
  final List<String> rules;
  final String? mapsUrl;
  final String? whatsappUrl;
  final List<RoomType> roomTypes;

  /// Semua foto untuk galeri: sampul kos lalu foto tiap tipe kamar.
  List<Photo> get gallery {
    final photos = [...images];
    if (photos.isEmpty && coverUrl != null) {
      photos.add(Photo(url: coverUrl!));
    }
    for (final type in roomTypes) {
      photos.addAll(type.images);
    }
    return photos;
  }
}

class Invoice {
  const Invoice({
    required this.number,
    required this.periodLabel,
    required this.dueDate,
    required this.amount,
    required this.statusValue,
    required this.statusLabel,
    required this.tone,
    required this.canPay,
    this.paidAt,
  });

  factory Invoice.fromJson(Map<String, dynamic> j) {
    final status = _map(j['status']);
    return Invoice(
      number: _str(j['number']),
      periodLabel: _str(j['period_label']),
      dueDate: _str(j['due_date']),
      amount: _int(j['amount']),
      statusValue: _str(status['value']),
      statusLabel: _str(status['label']),
      tone: _str(status['tone']),
      canPay: j['can_pay'] == true,
      paidAt: j['paid_at'] as String?,
    );
  }

  final String number;
  final String periodLabel;
  final String dueDate;
  final int amount;
  final String statusValue;
  final String statusLabel;
  final String tone;
  final bool canPay;
  final String? paidAt;
}

class LatestPayment {
  const LatestPayment({required this.amount, required this.method, required this.status, this.reviewNotes});

  factory LatestPayment.fromJson(Map<String, dynamic> j) => LatestPayment(
    amount: _int(j['amount']),
    method: _str(j['method']),
    status: Labeled.fromJson(j['status']),
    reviewNotes: j['review_notes'] as String?,
  );

  final int amount;
  final String method;
  final Labeled status;
  final String? reviewNotes;
}

class Booking {
  const Booking({
    required this.code,
    required this.status,
    required this.statusHint,
    required this.statusColor,
    required this.propertyName,
    required this.propertySlug,
    required this.propertyAddress,
    required this.roomCode,
    required this.roomTypeName,
    required this.customerName,
    required this.customerPhone,
    required this.startDate,
    required this.endDate,
    required this.durationMonths,
    required this.monthlyPrice,
    required this.deposit,
    required this.totalAmount,
    required this.acceptsPayment,
    required this.invoices,
    required this.webUrl,
    required this.createdAt,
    this.paymentDueAt,
    this.ownerNote,
    this.latestPayment,
    this.whatsappUrl,
  });

  factory Booking.fromJson(Map<String, dynamic> j) {
    final status = _map(j['status']);
    final property = _map(j['property']);
    final latest = j['latest_payment'];
    return Booking(
      code: _str(j['code']),
      status: Labeled(_str(status['value']), _str(status['label'])),
      statusHint: _str(status['hint']),
      statusColor: _str(status['color']),
      propertyName: _str(property['name']),
      propertySlug: _str(property['slug']),
      propertyAddress: _str(property['address']),
      roomCode: _str(_map(j['room'])['code']),
      roomTypeName: _str(_map(j['room_type'])['name']),
      customerName: _str(j['customer_name']),
      customerPhone: _str(j['customer_phone']),
      startDate: _str(j['start_date']),
      endDate: _str(j['end_date']),
      durationMonths: _int(j['duration_months']),
      monthlyPrice: _int(j['monthly_price']),
      deposit: _int(j['deposit']),
      totalAmount: _int(j['total_amount']),
      paymentDueAt: j['payment_due_at'] as String?,
      acceptsPayment: j['accepts_payment'] == true,
      ownerNote: j['owner_note'] as String?,
      latestPayment: latest is Map ? LatestPayment.fromJson(latest.cast<String, dynamic>()) : null,
      invoices: _list(j['invoices']).map(Invoice.fromJson).toList(),
      whatsappUrl: j['whatsapp_url'] as String?,
      webUrl: _str(j['web_url']),
      createdAt: _str(j['created_at']),
    );
  }

  final String code;
  final Labeled status;
  final String statusHint;
  final String statusColor;
  final String propertyName;
  final String propertySlug;
  final String propertyAddress;
  final String roomCode;
  final String roomTypeName;
  final String customerName;
  final String customerPhone;
  final String startDate;
  final String endDate;
  final int durationMonths;
  final int monthlyPrice;
  final int deposit;
  final int totalAmount;
  final String? paymentDueAt;
  final bool acceptsPayment;
  final String? ownerNote;
  final LatestPayment? latestPayment;
  final List<Invoice> invoices;
  final String? whatsappUrl;
  final String webUrl;
  final String createdAt;

  /// Tagihan pertama yang masih bisa dibayar (untuk tombol "Bayar tagihan").
  Invoice? get payableInvoice => invoices.where((i) => i.canPay).firstOrNull;
}

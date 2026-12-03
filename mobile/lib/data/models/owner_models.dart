/// Model data API pemilik kos (`/api/v1/owner/*`).
library;

int _int(Object? v) => v is num ? v.toInt() : int.tryParse('${v ?? ''}') ?? 0;

String _str(Object? v) => v?.toString() ?? '';

Map<String, dynamic> _map(Object? v) => v is Map ? v.cast<String, dynamic>() : const {};

List<Map<String, dynamic>> _list(Object? v) => v is List ? v.whereType<Map>().map((e) => e.cast<String, dynamic>()).toList() : const [];

/// Pemilik yang sedang login.
class OwnerUser {
  const OwnerUser({required this.name, required this.email, this.roles = const []});

  factory OwnerUser.fromJson(Map<String, dynamic> j) =>
      OwnerUser(name: _str(j['name']), email: _str(j['email']), roles: (j['roles'] as List? ?? const []).map((e) => '$e').toList());

  final String name;
  final String email;
  final List<String> roles;
}

class OwnerKpi {
  const OwnerKpi({
    required this.revenue,
    required this.occupancy,
    required this.occupied,
    required this.rooms,
    required this.available,
    required this.unpaidAmount,
    required this.unpaidCount,
    required this.overdueCount,
    required this.pendingBookings,
    required this.paymentReview,
  });

  factory OwnerKpi.fromJson(Map<String, dynamic> j) => OwnerKpi(
    revenue: _int(j['revenue']),
    occupancy: _int(j['occupancy']),
    occupied: _int(j['occupied']),
    rooms: _int(j['rooms']),
    available: _int(j['available']),
    unpaidAmount: _int(j['unpaid_amount']),
    unpaidCount: _int(j['unpaid_count']),
    overdueCount: _int(j['overdue_count']),
    pendingBookings: _int(j['pending_bookings']),
    paymentReview: _int(j['payment_review']),
  );

  final int revenue;
  final int occupancy;
  final int occupied;
  final int rooms;
  final int available;
  final int unpaidAmount;
  final int unpaidCount;
  final int overdueCount;
  final int pendingBookings;
  final int paymentReview;
}

class ChartPoint {
  const ChartPoint(this.label, this.value, this.current);

  final String label;
  final int value;
  final bool current;
}

class OwnerDashboard {
  const OwnerDashboard({required this.kpi, required this.chart, required this.dueSoon});

  factory OwnerDashboard.fromJson(Map<String, dynamic> j) => OwnerDashboard(
    kpi: OwnerKpi.fromJson(_map(j['kpi'])),
    chart: _list(j['chart']).map((c) => ChartPoint(_str(c['label']), _int(c['value']), c['current'] == true)).toList(),
    dueSoon: _list(j['due_soon']).map(OwnerInvoice.fromJson).toList(),
  );

  final OwnerKpi kpi;
  final List<ChartPoint> chart;
  final List<OwnerInvoice> dueSoon;
}

class OwnerInvoice {
  const OwnerInvoice({
    required this.number,
    required this.periodLabel,
    required this.dueDate,
    required this.amount,
    required this.statusValue,
    required this.statusLabel,
    required this.tone,
    required this.isOpen,
    required this.isOverdue,
    this.paidAt,
    this.paidVia,
    this.bookingCode,
    this.customerName,
    this.customerPhone,
    this.propertyName,
    this.roomCode,
    this.whatsappReminderUrl,
  });

  factory OwnerInvoice.fromJson(Map<String, dynamic> j) {
    final status = _map(j['status']);
    return OwnerInvoice(
      number: _str(j['number']),
      periodLabel: _str(j['period_label']),
      dueDate: _str(j['due_date']),
      amount: _int(j['amount']),
      statusValue: _str(status['value']),
      statusLabel: _str(status['label']),
      tone: _str(status['tone']),
      isOpen: j['is_open'] == true,
      isOverdue: j['is_overdue'] == true,
      paidAt: j['paid_at'] as String?,
      paidVia: j['paid_via'] as String?,
      bookingCode: j['booking_code'] as String?,
      customerName: j['customer_name'] as String?,
      customerPhone: j['customer_phone'] as String?,
      propertyName: j['property_name'] as String?,
      roomCode: j['room_code'] as String?,
      whatsappReminderUrl: j['whatsapp_reminder_url'] as String?,
    );
  }

  final String number;
  final String periodLabel;
  final String dueDate;
  final int amount;
  final String statusValue;
  final String statusLabel;
  final String tone;
  final bool isOpen;
  final bool isOverdue;
  final String? paidAt;
  final String? paidVia;
  final String? bookingCode;
  final String? customerName;
  final String? customerPhone;
  final String? propertyName;
  final String? roomCode;
  final String? whatsappReminderUrl;
}

class OwnerPayment {
  const OwnerPayment({
    required this.id,
    required this.payerName,
    required this.method,
    required this.amount,
    required this.transferredAt,
    required this.statusLabel,
    required this.statusColor,
    required this.isPending,
    required this.createdAt,
    this.notes,
    this.reviewNotes,
    this.invoiceNumber,
    this.proofUrl,
  });

  factory OwnerPayment.fromJson(Map<String, dynamic> j) {
    final status = _map(j['status']);
    return OwnerPayment(
      id: _int(j['id']),
      payerName: _str(j['payer_name']),
      method: _str(j['method']),
      amount: _int(j['amount']),
      transferredAt: _str(j['transferred_at']),
      statusLabel: _str(status['label']),
      statusColor: _str(status['color']),
      isPending: j['is_pending'] == true,
      createdAt: _str(j['created_at']),
      notes: j['notes'] as String?,
      reviewNotes: j['review_notes'] as String?,
      invoiceNumber: j['invoice_number'] as String?,
      proofUrl: j['proof_url'] as String?,
    );
  }

  final int id;
  final String payerName;
  final String method;
  final int amount;
  final String transferredAt;
  final String statusLabel;
  final String statusColor;
  final bool isPending;
  final String createdAt;
  final String? notes;
  final String? reviewNotes;
  final String? invoiceNumber;
  final String? proofUrl;
}

class OwnerBooking {
  const OwnerBooking({
    required this.code,
    required this.statusValue,
    required this.statusLabel,
    required this.statusColor,
    required this.propertyName,
    required this.roomCode,
    required this.roomTypeName,
    required this.customerName,
    required this.customerPhone,
    required this.customerEmail,
    required this.startDate,
    required this.endDate,
    required this.durationMonths,
    required this.monthlyPrice,
    required this.deposit,
    required this.totalAmount,
    required this.actions,
    required this.payments,
    required this.invoices,
    required this.createdAt,
    this.customerGender,
    this.customerOccupation,
    this.paymentDueAt,
    this.notes,
    this.adminNotes,
    this.whatsappCustomerUrl,
  });

  factory OwnerBooking.fromJson(Map<String, dynamic> j) {
    final status = _map(j['status']);
    final customer = _map(j['customer']);
    final actions = _map(j['actions']);
    return OwnerBooking(
      code: _str(j['code']),
      statusValue: _str(status['value']),
      statusLabel: _str(status['label']),
      statusColor: _str(status['color']),
      propertyName: _str(_map(j['property'])['name']),
      roomCode: _str(_map(j['room'])['code']),
      roomTypeName: _str(_map(j['room_type'])['name']),
      customerName: _str(customer['name']),
      customerPhone: _str(customer['phone']),
      customerEmail: _str(customer['email']),
      customerGender: customer['gender'] as String?,
      customerOccupation: customer['occupation'] as String?,
      startDate: _str(j['start_date']),
      endDate: _str(j['end_date']),
      durationMonths: _int(j['duration_months']),
      monthlyPrice: _int(j['monthly_price']),
      deposit: _int(j['deposit']),
      totalAmount: _int(j['total_amount']),
      paymentDueAt: j['payment_due_at'] as String?,
      notes: j['notes'] as String?,
      adminNotes: j['admin_notes'] as String?,
      actions: {for (final e in actions.entries) e.key: e.value == true},
      payments: _list(j['payments']).map(OwnerPayment.fromJson).toList(),
      invoices: _list(j['invoices']).map(OwnerInvoice.fromJson).toList(),
      whatsappCustomerUrl: j['whatsapp_customer_url'] as String?,
      createdAt: _str(j['created_at']),
    );
  }

  final String code;
  final String statusValue;
  final String statusLabel;
  final String statusColor;
  final String propertyName;
  final String roomCode;
  final String roomTypeName;
  final String customerName;
  final String customerPhone;
  final String customerEmail;
  final String? customerGender;
  final String? customerOccupation;
  final String startDate;
  final String endDate;
  final int durationMonths;
  final int monthlyPrice;
  final int deposit;
  final int totalAmount;
  final String? paymentDueAt;
  final String? notes;
  final String? adminNotes;

  /// Aksi yang diizinkan server untuk status saat ini: confirm, reject, cancel, complete.
  final Map<String, bool> actions;
  final List<OwnerPayment> payments;
  final List<OwnerInvoice> invoices;
  final String? whatsappCustomerUrl;
  final String createdAt;

  bool can(String action) => actions[action] ?? false;
}

/// Halaman daftar + meta (jumlah per status).
class OwnerPage<T> {
  const OwnerPage({required this.items, required this.counts, required this.total});

  final List<T> items;
  final Map<String, int> counts;
  final int total;
}

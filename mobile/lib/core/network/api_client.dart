import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';

import '../config/app_config.dart';
import 'api_exception.dart';

/// Pembungkus Dio untuk seluruh panggilan API Kos Sync.
///
/// Respons sukses memakai envelope `{ success, message, data, meta }`;
/// respons gagal `{ status, message, errors? }`. Keduanya dibongkar di sini
/// sehingga repository cukup menerima isi `data` atau [ApiException].
class ApiClient {
  ApiClient() {
    _dio = Dio(
      BaseOptions(
        baseUrl: AppConfig.apiUrl,
        connectTimeout: AppConfig.connectTimeout,
        receiveTimeout: AppConfig.receiveTimeout,
        headers: const {'Accept': 'application/json'},
        // Status 4xx tetap diterima agar pesan validasi server bisa dibaca.
        validateStatus: (status) => status != null && status < 500,
      ),
    );

    if (kDebugMode) {
      _dio.interceptors.add(LogInterceptor(requestBody: false, responseBody: false));
    }
  }

  late final Dio _dio;

  /// Token Bearer pemilik kos (null = mode penyewa/tamu).
  String? _token;

  /// Dipanggil saat server menolak token (401) agar sesi pemilik dibersihkan.
  void Function()? onUnauthorized;

  set token(String? value) => _token = value;

  bool get hasToken => _token != null;

  /// Arahkan ulang permintaan berikutnya setelah alamat server diubah.
  void refreshBaseUrl() => _dio.options.baseUrl = AppConfig.apiUrl;

  Options get _options => Options(headers: {if (_token != null) 'Authorization': 'Bearer $_token'});

  Future<ApiResponse> get(String path, {Map<String, dynamic>? query}) =>
      _send(() => _dio.get<dynamic>(path, queryParameters: _clean(query), options: _options));

  Future<ApiResponse> post(String path, {Object? data}) => _send(() => _dio.post<dynamic>(path, data: data, options: _options));

  /// Unduh berkas privat (mis. bukti transfer) memakai token pemilik.
  Future<Uint8List> bytes(String url) async {
    try {
      final response = await _dio.get<List<int>>(
        url,
        options: _options.copyWith(responseType: ResponseType.bytes, headers: {..._options.headers!, 'Accept': '*/*'}),
      );
      if ((response.statusCode ?? 0) >= 400) {
        _checkUnauthorized(response.statusCode);
        throw ApiException(_fallback(response.statusCode ?? 0), statusCode: response.statusCode);
      }
      return Uint8List.fromList(response.data ?? const []);
    } on DioException catch (e) {
      throw ApiException(_networkMessage(e), statusCode: e.response?.statusCode);
    }
  }

  void _checkUnauthorized(int? status) {
    if (status == 401 && _token != null) {
      onUnauthorized?.call();
    }
  }

  Map<String, dynamic>? _clean(Map<String, dynamic>? query) {
    query?.removeWhere((_, value) => value == null || (value is String && value.isEmpty));
    return query;
  }

  Future<ApiResponse> _send(Future<Response<dynamic>> Function() request) async {
    try {
      final response = await request();
      final body = response.data;
      final map = body is Map<String, dynamic> ? body : <String, dynamic>{};
      final status = response.statusCode ?? 0;

      if (status >= 200 && status < 300) {
        return ApiResponse(
          data: map['data'],
          message: map['message'] as String? ?? '',
          meta: (map['meta'] as Map?)?.cast<String, dynamic>() ?? const {},
        );
      }

      _checkUnauthorized(status);
      throw ApiException(map['message'] as String? ?? _fallback(status), statusCode: status, errors: _errors(map['errors']));
    } on DioException catch (e) {
      final status = e.response?.statusCode;
      final body = e.response?.data;
      if (body is Map && body['message'] is String) {
        throw ApiException(body['message'] as String, statusCode: status, errors: _errors(body['errors']));
      }
      throw ApiException(_networkMessage(e), statusCode: status);
    }
  }

  Map<String, List<String>> _errors(Object? raw) {
    if (raw is! Map) {
      return const {};
    }
    return raw.map((key, value) => MapEntry(key.toString(), value is List ? value.map((v) => v.toString()).toList() : [value.toString()]));
  }

  String _fallback(int status) => switch (status) {
    404 => 'Data tidak ditemukan.',
    419 => 'Sesi kedaluwarsa. Coba lagi.',
    422 => 'Data yang dikirim tidak valid.',
    429 => 'Terlalu banyak permintaan. Coba lagi sebentar lagi.',
    _ => 'Permintaan tidak dapat diproses ($status).',
  };

  String _networkMessage(DioException e) => switch (e.type) {
    DioExceptionType.connectionTimeout ||
    DioExceptionType.receiveTimeout ||
    DioExceptionType.sendTimeout => 'Server terlalu lama merespons. Periksa koneksi internet Anda.',
    DioExceptionType.connectionError =>
      'Tidak dapat terhubung ke server ${AppConfig.baseUrl}. Periksa koneksi atau alamat server di menu Lainnya.',
    DioExceptionType.badResponse => 'Terjadi kesalahan pada server. Silakan coba lagi.',
    _ => 'Terjadi kesalahan jaringan. Silakan coba lagi.',
  };
}

/// Isi respons sukses yang sudah dibongkar dari envelope.
class ApiResponse {
  const ApiResponse({required this.data, required this.message, this.meta = const {}});

  final dynamic data;
  final String message;
  final Map<String, dynamic> meta;

  Map<String, dynamic> get map => (data as Map).cast<String, dynamic>();

  List<Map<String, dynamic>> get list => (data as List).map((e) => (e as Map).cast<String, dynamic>()).toList();
}

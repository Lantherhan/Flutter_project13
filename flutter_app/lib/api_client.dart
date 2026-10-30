import 'dart:convert';
import 'package:http/http.dart' as http;
import 'config.dart';
import 'models.dart';

/// Every failure path ends up here with a friendly message:
///  0 SERVICE_UNAVAILABLE | 401 UNAUTHENTICATED | 403 FORBIDDEN
///  409 conflict codes | 422 validation | 5xx SERVER_ERROR
class ApiException implements Exception {
  final int status;
  final String code;
  final String message;
  ApiException(this.status, this.code, this.message);
  @override
  String toString() => message;
}

class ApiClient {
  static AppUser? user;

  static Future<dynamic> get(String path) => _request('GET', path);
  static Future<dynamic> post(String path, [Map<String, dynamic>? body]) =>
      _request('POST', path, body);

  /// Retry policy (client): GET is retried up to 3 times with backoff on
  /// network failure. POST is never auto-retried (would risk duplicate actions).
  static Future<dynamic> _request(String method, String path,
      [Map<String, dynamic>? body]) async {
    final uri = Uri.parse('$apiBaseUrl$path');
    final headers = {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      if (user != null) 'X-User-Id': '${user!.id}',
    };
    final maxAttempts = method == 'GET' ? 3 : 1;

    for (var attempt = 1;; attempt++) {
      try {
        final res = method == 'GET'
            ? await http.get(uri, headers: headers).timeout(const Duration(seconds: 8))
            : await http
                .post(uri, headers: headers, body: jsonEncode(body ?? {}))
                .timeout(const Duration(seconds: 8));
        return _handle(res);
      } on ApiException {
        rethrow;
      } catch (_) {
        if (attempt >= maxAttempts) {
          throw ApiException(0, 'SERVICE_UNAVAILABLE',
              'Server is not reachable right now. Please try again.');
        }
        await Future.delayed(Duration(milliseconds: 400 * attempt));
      }
    }
  }

  static dynamic _handle(http.Response res) {
    dynamic data;
    try {
      data = res.body.isEmpty ? null : jsonDecode(res.body);
    } catch (_) {
      data = null;
    }
    if (res.statusCode >= 200 && res.statusCode < 300) return data;

    if (res.statusCode >= 500) {
      throw ApiException(res.statusCode, 'SERVER_ERROR',
          'Something went wrong on the server. Please try again later.');
    }
    if (res.statusCode == 422) {
      throw ApiException(422, 'VALIDATION', (data?['message'] ?? 'Invalid input.') as String);
    }
    final err = data is Map ? data['error'] : null;
    throw ApiException(res.statusCode, (err?['code'] ?? 'HTTP_${res.statusCode}') as String,
        (err?['message'] ?? 'Request failed (${res.statusCode}).') as String);
  }

  // ----- typed helpers -----
  static Future<List<AppUser>> demoUsers() async =>
      (await get('/demo-users') as List).map((e) => AppUser.fromJson(e)).toList();
  static Future<List<Slot>> slots() async =>
      (await get('/slots') as List).map((e) => Slot.fromJson(e)).toList();
  static Future<List<Consultation>> consultations() async =>
      (await get('/consultations') as List).map((e) => Consultation.fromJson(e)).toList();
  static Future<List<Consultation>> attention() async =>
      (await get('/attention') as List).map((e) => Consultation.fromJson(e)).toList();
}

import 'dart:async';
import 'dart:convert';
import 'package:flutter/foundation.dart';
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
  static String? _accessToken;
  static http.Client? _clientOverride;

  @visibleForTesting
  static set clientOverride(http.Client? client) => _clientOverride = client;

  static Future<dynamic> get(String path) => _request('GET', path);
  static Future<dynamic> post(String path, [Map<String, dynamic>? body]) =>
      _request('POST', path, body: body);

  static Future<AppUser> login(String email, String password) async {
    clearSession();
    final response = await _request(
      'POST',
      '/login',
      body: {'email': email, 'password': password},
      includeAuth: false,
    );
    return _acceptSession(response);
  }

  static Future<AppUser> registerStudent(String name, String email,
      String password, String passwordConfirmation) async {
    clearSession();
    final response = await _request(
      'POST',
      '/register',
      body: {
        'name': name,
        'email': email,
        'password': password,
        'password_confirmation': passwordConfirmation,
      },
      includeAuth: false,
    );
    return _acceptSession(response);
  }

  static Future<void> logout() async {
    try {
      await post('/logout');
    } finally {
      clearSession();
    }
  }

  static void clearSession() {
    _accessToken = null;
    user = null;
  }

  /// Retry policy (client): GET is retried up to 3 times with backoff on
  /// network failure. POST is never auto-retried (would risk duplicate actions).
  static Future<dynamic> _request(String method, String path,
      {Map<String, dynamic>? body, bool includeAuth = true}) async {
    final baseUri = Uri.parse(apiBaseUrl);
    if (!kDebugMode && baseUri.scheme != 'https') {
      throw ApiException(0, 'HTTPS_REQUIRED',
          'Configure API_BASE_URL to use HTTPS for release builds.');
    }
    final uri = Uri.parse('$apiBaseUrl$path');
    final headers = {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      if (includeAuth && _accessToken != null)
        'Authorization': 'Bearer $_accessToken',
    };
    final maxAttempts = method == 'GET' ? 3 : 1;
    final client = _clientOverride;

    for (var attempt = 1;; attempt++) {
      try {
        final response = method == 'GET'
            ? client?.get(uri, headers: headers) ??
                http.get(uri, headers: headers)
            : client?.post(uri,
                    headers: headers, body: jsonEncode(body ?? {})) ??
                http.post(uri, headers: headers, body: jsonEncode(body ?? {}));
        final res = await response.timeout(const Duration(seconds: 8));
        return _handle(res);
      } on ApiException {
        rethrow;
      } on http.ClientException {
        if (attempt >= maxAttempts) {
          throw ApiException(0, 'SERVICE_UNAVAILABLE',
              'Server is not reachable right now. Please try again.');
        }
        await Future.delayed(Duration(milliseconds: 400 * attempt));
      } on TimeoutException {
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
    if (res.body.isNotEmpty) {
      try {
        data = jsonDecode(res.body);
      } on FormatException {
        if (res.statusCode >= 200 && res.statusCode < 300) {
          throw ApiException(res.statusCode, 'INVALID_RESPONSE',
              'The server returned an invalid response.');
        }
      }
    }
    if (res.statusCode >= 200 && res.statusCode < 300) return data;

    if (res.statusCode >= 500) {
      throw ApiException(res.statusCode, 'SERVER_ERROR',
          'Something went wrong on the server. Please try again later.');
    }
    if (res.statusCode == 422) {
      final message = data is Map && data['message'] is String
          ? data['message'] as String
          : 'Invalid input.';
      throw ApiException(422, 'VALIDATION', message);
    }
    final err = data is Map ? data['error'] : null;
    final code = err is Map && err['code'] is String
        ? err['code'] as String
        : res.statusCode == 401
            ? 'UNAUTHENTICATED'
            : 'HTTP_${res.statusCode}';
    final message = err is Map && err['message'] is String
        ? err['message'] as String
        : data is Map && data['message'] is String
            ? data['message'] as String
            : 'Request failed (${res.statusCode}).';
    throw ApiException(res.statusCode, code, message);
  }

  static AppUser _acceptSession(dynamic response) {
    if (response is! Map ||
        response['access_token'] is! String ||
        response['user'] is! Map) {
      throw ApiException(502, 'INVALID_RESPONSE',
          'The server returned an invalid sign-in response.');
    }

    final payload = Map<String, dynamic>.from(response['user'] as Map);
    _accessToken = response['access_token'] as String;
    user = AppUser.fromJson(payload);
    return user!;
  }

  // ----- typed helpers -----
  static Future<List<Slot>> slots() async =>
      (await get('/slots') as List).map((e) => Slot.fromJson(e)).toList();
  static Future<List<Consultation>> consultations() async =>
      (await get('/consultations') as List)
          .map((e) => Consultation.fromJson(e))
          .toList();
  static Future<List<Consultation>> attention() async =>
      (await get('/attention') as List)
          .map((e) => Consultation.fromJson(e))
          .toList();
}

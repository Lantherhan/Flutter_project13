import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

import '../lib/api_client.dart';
import '../lib/models.dart';
import '../lib/screens/home_screen.dart';
import '../lib/screens/login_screen.dart';

void main() {
  late List<MockClient> clients;

  setUp(() {
    clients = [];
    ApiClient.clearSession();
  });

  tearDown(() {
    ApiClient.clearSession();
    ApiClient.clientOverride = null;
    for (final client in clients) {
      client.close();
    }
  });

  MockClient installClient(
    Future<http.Response> Function(http.Request request) handler,
  ) {
    final client = MockClient(handler);
    clients.add(client);
    ApiClient.clientOverride = client;
    return client;
  }

  test('student registration keeps its bearer token for later API calls',
      () async {
    final requests = <http.Request>[];
    installClient((request) async {
      requests.add(request);
      if (request.url.path.endsWith('/register')) {
        final body = jsonDecode(request.body) as Map<String, dynamic>;
        expect(body['password_confirmation'], 'strong-password-123');
        return http.Response(
          jsonEncode({
            'access_token': 'token-id|secret',
            'user': {'id': 7, 'name': 'Student One', 'role': 'student'},
          }),
          201,
        );
      }

      return http.Response(
        jsonEncode({
          'user': {'id': 7, 'name': 'Student One', 'role': 'student'},
        }),
        200,
      );
    });

    final user = await ApiClient.registerStudent(
      'Student One',
      'student@example.com',
      'strong-password-123',
      'strong-password-123',
    );
    await ApiClient.get('/me');

    expect(user.role, 'student');
    expect(requests, hasLength(2));
    expect(requests.first.headers['Authorization'], isNull);
    expect(requests.last.headers['Authorization'], 'Bearer token-id|secret');
  });

  test('logout clears the local session even when the API fails', () async {
    installClient((_) async => http.Response(
          jsonEncode({
            'access_token': 'token-id|secret',
            'user': {'id': 7, 'name': 'Student One', 'role': 'student'},
          }),
          200,
        ));
    await ApiClient.login('student@example.com', 'password');

    installClient((request) async {
      expect(request.headers['Authorization'], 'Bearer token-id|secret');
      return http.Response('{"message":"Unavailable"}', 503);
    });

    await expectLater(
      ApiClient.logout(),
      throwsA(
          isA<ApiException>().having((error) => error.status, 'status', 503)),
    );
    expect(ApiClient.user, isNull);
  });

  testWidgets('registration validates input before sending a request',
      (tester) async {
    var requestCount = 0;
    installClient((_) async {
      requestCount++;
      return http.Response('{}', 200);
    });

    await tester.pumpWidget(const MaterialApp(home: LoginScreen()));
    await tester.tap(find.text('Create a student account'));
    await tester.pumpAndSettle();

    final fields = find.byType(TextFormField);
    await tester.enterText(fields.at(0), 'Student One');
    await tester.enterText(fields.at(1), 'student@example.com');
    await tester.enterText(fields.at(2), 'short');
    await tester.enterText(fields.at(3), 'short');
    await tester
        .tap(find.widgetWithText(FilledButton, 'Create student account'));
    await tester.pumpAndSettle();

    expect(find.text('Use at least 12 characters.'), findsOneWidget);
    expect(requestCount, 0);
  });

  testWidgets('faculty dashboard shows the needs-action tab', (tester) async {
    installClient((_) async => http.Response('[]', 200));

    await tester.pumpWidget(MaterialApp(
      home: HomeScreen(user: AppUser(8, 'Faculty One', 'faculty')),
    ));
    await tester.pumpAndSettle();

    expect(find.text('Needs action'), findsOneWidget);
  });
}

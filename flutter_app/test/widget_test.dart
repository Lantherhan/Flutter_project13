import 'package:flutter_test/flutter_test.dart';

import 'package:consultation_scheduler/main.dart';

void main() {
  testWidgets('scheduler opens on the sign-in screen', (tester) async {
    await tester.pumpWidget(const ConsultationApp());

    expect(find.text('Sign in'), findsNWidgets(2));
    expect(find.text('Create a student account'), findsOneWidget);
  });
}

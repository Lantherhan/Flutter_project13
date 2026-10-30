import 'package:flutter/material.dart';
import 'screens/login_screen.dart';

void main() => runApp(const ConsultationApp());

class ConsultationApp extends StatelessWidget {
  const ConsultationApp({super.key});
  @override
  Widget build(BuildContext context) => MaterialApp(
        title: 'Faculty Consultation Scheduler',
        debugShowCheckedModeBanner: false,
        theme: ThemeData(colorSchemeSeed: Colors.indigo, useMaterial3: true),
        home: const LoginScreen(),
      );
}

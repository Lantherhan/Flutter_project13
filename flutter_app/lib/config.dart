import 'package:flutter/foundation.dart';

/// Flutter Web (Chrome) talks to localhost; the Android emulator reaches the
/// host machine through 10.0.2.2. For a real phone, use your PC's LAN IP.
String get apiBaseUrl =>
    kIsWeb ? 'http://localhost:8000/api' : 'http://10.0.2.2:8000/api';

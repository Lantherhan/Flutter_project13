# Faculty Consultation Scheduler - Flutter client

This folder contains the Flutter Web and mobile client.

## Local Web run

Start the Laravel API, then run:

```powershell
flutter pub get
flutter run -d chrome --dart-define=API_BASE_URL=http://127.0.0.1:8000/api
```

The API must allow local HTTP for development. Do not use this URL for a
release build.

## Release Web build

Use the real HTTPS API origin for the deployment:

```powershell
flutter build web --release --dart-define=API_BASE_URL=https://api.example.edu/api
```

The generated site is in `build/web`. The release client rejects non-HTTPS API
URLs; replace the example origin before deployment.

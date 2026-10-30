# Faculty Consultation Scheduler – Week 13 starter (~40%)

Laravel API (`backend/`) + Flutter app (`flutter_app/`).

## A. Backend (Laravel 11/12, PHP 8.2+)
```bash
composer create-project laravel/laravel consultation-api
cd consultation-api
php artisan install:api          # creates routes/api.php support
```
Now copy everything inside `backend/` of this zip into `consultation-api/`
(overwrite when asked: User.php, DatabaseSeeder.php, routes/api.php, routes/console.php).

```bash
php artisan migrate:fresh --seed
php artisan test                 # runs tests/Feature/ConsultationFlowTest.php
php artisan serve                # http://localhost:8000
# second terminal (reminder scheduler):
php artisan schedule:work
```
(SQLite is the Laravel default, so no database setup is needed.)

## B. Flutter (Android Studio)
```bash
flutter create consultation_scheduler
```
Copy `flutter_app/lib/` and `flutter_app/pubspec.yaml` over the new project (replace its `lib/` and `pubspec.yaml`), then:
```bash
flutter pub get
flutter run -d chrome            # Flutter Web
# or choose an Android emulator in Android Studio (uses http://10.0.2.2:8000)
```
Open the project folder in Android Studio and install the Flutter + Dart plugins if asked.
Real phone: edit `lib/config.dart` and use your PC's LAN IP; run `php artisan serve --host=0.0.0.0`.

## What is done (40%)
Publish slots, book, waiting list, confirm, complete, cancel, reschedule, conflict detection,
slot release → waitlist promotion, reminder scheduling with retry/recovery, staff "needs action" view,
structured logs, 8 feature tests, and `docs/WEEK13_NOTES.md`.

## Next steps
Week 14 – Sanctum login, real role authorization, HTTPS, input hardening.
Week 15 – Flutter state tests, API tests, regression evidence.

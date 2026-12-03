# Faculty Consultation Scheduler – Week 13 (SA7)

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

## Week 13 scope

The Week 13 automation foundation is implemented:

- Detect overlapping faculty slots and student consultation conflicts.
- Schedule reminders and retry transient delivery failures.
- Route permanent or exhausted reminder failures to the staff "Needs action" screen.
- Promote the first eligible waiting student when a booked slot is cancelled or released.
- Reset reminder delivery state when a consultation is rescheduled.
- Record structured workflow logs without names or email addresses.

The Laravel feature suite contains 10 workflow tests, including transient recovery,
permanent-failure routing, wait-list promotion, and reminder reset on rescheduling.

## What is done

Publish slots, book, waiting list, confirm, complete, cancel, reschedule, conflict detection,
slot release → waitlist promotion, reminder scheduling with retry/recovery, staff "needs action" view,
structured logs, and `docs/WEEK13_NOTES.md`.

Implementation details and screenshot evidence are in
[`docs/WEEK13_IMPLEMENTATION_REPORT.md`](docs/WEEK13_IMPLEMENTATION_REPORT.md).

## Completed milestones
- Week 14 – Sanctum login, Student/Faculty authorization, HTTPS, and input hardening.
- Week 15 – Flutter state tests, API tests, and regression evidence. See
  [`docs/WEEK15_TEST_REPORT.md`](docs/WEEK15_TEST_REPORT.md).
- Week 16 – bounded performance/reliability evaluation and deployment readiness. See
  [`docs/WEEK16_PERFORMANCE_RELIABILITY_DEPLOYMENT.md`](docs/WEEK16_PERFORMANCE_RELIABILITY_DEPLOYMENT.md).

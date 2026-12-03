# Week 16 Performance, Reliability, and Deployment Evaluation

Date: 2026-12-03

## Readiness recommendation

**Conditional / not approved for production deployment yet.** The local API
passed a small bounded read workload with no HTTP errors, its database health
signal detects an unavailable database, query indexes were applied, and a
release-mode Flutter Web build succeeded. This is prototype evidence only; it
does not establish production capacity or availability.

## Workload models and local measurements

The measurements below used the isolated Laravel validation host over
`127.0.0.1`, backed by the local XAMPP MariaDB schema. The ordinary profile
issued 10 requests per endpoint with two workers. The peak-burst profile issued
30 requests per endpoint with four workers. Requests were limited to
`GET /api/health` and authenticated `GET /api/slots`; there was no write load
or external traffic.

| Profile | Endpoint | Requests | P50 | P95 | Throughput | Errors |
| --- | --- | ---: | ---: | ---: | ---: | ---: |
| Ordinary | `/api/health` | 10 | 95 ms | 438 ms | 11.76 req/s | 0 |
| Ordinary | `/api/slots` | 10 | 76 ms | 118 ms | 22.21 req/s | 0 |
| Peak burst | `/api/health` | 30 | 172 ms | 257 ms | 22.65 req/s | 0 |
| Peak burst | `/api/slots` | 30 | 169 ms | 236 ms | 22.86 req/s | 0 |

These are short localhost observations, not a statistically significant
benchmark. A separate 25-request, four-worker health sample measured P50 155 ms,
P95 346 ms, 20.77 req/s, and zero errors. During that sample, PHP working set
was 49.1 MB before/after and MariaDB was 12.2 MB before and 12.7 MB after.
Per-process CPU deltas were below the reporting resolution and are not treated
as a CPU capacity result.

## Reliability and monitoring

- `GET /api/health` now runs `SELECT 1`. It reports database readiness with
  HTTP 200; on a PDO connection/query failure it logs a sanitized event and
  returns HTTP 503 without database details.
- Automated feature tests verify both the healthy and unavailable-database
  responses. API errors are also recorded by Laravel's normal error logging.
- The reminder command is scheduled every minute with `withoutOverlapping()`.
  The deployment operator must monitor the scheduler process and reminder
  status; there is no separate scheduler heartbeat endpoint yet.
- Added indexes support student/status consultation lookups, reminder dispatch,
  and ordered wait-list release. The new additive migration ran successfully
  against XAMPP MariaDB and its indexes were verified with `SHOW INDEX`.
- `flutter build web --release --dart-define=API_BASE_URL=https://api.example.invalid/api`
  completed. The example host is deliberately non-routable and must be replaced
  with the real HTTPS API URL before release.

## Environment comparison

| Environment | Evidence / fit | Limitation |
| --- | --- | --- |
| Automated feature tests | SQLite; 22 Laravel tests passed in this evaluation. Fast and deterministic for workflow/validation checks. | Does not measure MariaDB, Apache, network latency, or production load. |
| Local XAMPP integration | MariaDB 10.4.32; API served by the PHP 8.5.9 CLI validation host. Bounded HTTP measurements above; migration verified. | The installed XAMPP Apache PHP is 8.2.12 and cannot run the resolved Laravel 12.75 dependency set, which requires PHP 8.4.1+. Apache integration was not validated. |
| Production target | Not provisioned or load-tested. Recommend a supported PHP runtime, HTTPS, managed/backed-up database, static Flutter hosting, and monitored scheduler. | No production URL, capacity numbers, backup restore drill, or hosting configuration is available. |

The backend directory is an application overlay rather than a complete
Composer project. Before production, create and lock the Laravel host
dependencies, then ensure the PHP version used by Apache/worker processes
matches those locked dependencies. Do not copy local `.env` credentials into
source control.

## Deployment, rollback, and recovery rehearsal

1. Back up the database and verify the backup can be read before deployment.
   Never use `migrate:fresh` against a retained environment.
2. Build Flutter Web with the production HTTPS API URL and deploy the contents
   of `flutter_app/build/web` to static hosting.
3. Deploy the Laravel overlay to a compatible host, set secrets in the host
   environment, run `php artisan migrate --force`, and start the scheduler.
4. Verify HTTPS, `GET /api/health`, registration/login, role-denial behavior,
   one consultation workflow, and reminder processing before opening traffic.
5. On an application regression, restore the previous static assets and API
   release. The Week 16 index migration is additive and has a `down()` path;
   only roll it back after confirming it is the latest migration and the
   previous release does not depend on it.
6. If data integrity is affected, stop writes, restore a verified backup to a
   separate database first, compare records, and only then decide whether to
   promote the restore. No destructive reset is part of the recovery procedure.

## Outstanding production gates

- Resolve the PHP 8.2 XAMPP Apache / PHP 8.4.1 Laravel 12 compatibility gap.
- Provision HTTPS hosting, secrets, CORS allow-list, static asset hosting, and
  a supervised scheduler.
- Integrate a real reminder delivery provider; current delivery is simulated.
- Repeat performance tests with representative data volumes, write workflows,
  realistic network latency, and a production-like host. Define numeric
  service-level objectives before making capacity claims.
- Perform a timed backup-restore and application rollback drill in staging.

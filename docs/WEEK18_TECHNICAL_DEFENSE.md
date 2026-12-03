# Week 18 Technical Defense and Demonstration

## Demonstration outline

1. Start the Laravel API and its scheduler against a disposable database.
2. Start the Flutter Web client with the API URL for that environment.
3. Sign in as a student, inspect an available faculty slot, and submit a
   consultation request.
4. Sign in as faculty, locate the request, confirm it, and mark it complete.
5. Return to the student view and verify the updated consultation status.
6. If the live environment is unavailable, use the automated feature/widget
   test results and the committed screenshots linked below. Do not present
   screenshots as a substitute for live user acceptance.

## Evidence map

| Claim | Evidence |
| --- | --- |
| Faculty availability is shown in Flutter Web. | [`week18-faculty-slots.png`](screenshots/week18-faculty-slots.png) |
| Faculty can confirm a student request. | [`week18-faculty-confirmed.png`](screenshots/week18-faculty-confirmed.png) |
| API role checks and consultation workflow work in controlled tests. | `backend/tests/Feature/` |
| Web sign-in, narrow layout, and refreshable empty state have focused widget coverage. | `flutter_app/test/auth_flow_test.dart` and `flutter_app/test/widget_test.dart` |
| API operations and bearer security are documented. | [`openapi.yaml`](openapi.yaml) |
| Performance and deployment readiness have bounded local measurements and explicit caveats. | [`WEEK16_PERFORMANCE_RELIABILITY_DEPLOYMENT.md`](WEEK16_PERFORMANCE_RELIABILITY_DEPLOYMENT.md) |
| UAT scope, architecture, trade-offs, and maintenance decisions are recorded. | [`WEEK17_UAT_OPENAPI_ARCHITECTURE.md`](WEEK17_UAT_OPENAPI_ARCHITECTURE.md) |

The screenshots show controlled demo accounts, not real users. The UAT was
performed internally; no external student/faculty acceptance session was
conducted.

## Technical defense points

- **Why validate and authorize on the API?** Client checks improve usability,
  but the server enforces roles, ownership, and workflow transitions so a
  modified client cannot grant itself faculty access.
- **How is a conflicting booking handled?** The API service applies
  transactional checks around slot and consultation state; database indexes
  support the lookup patterns. Production concurrency still needs load tests.
- **What happens when a reminder cannot be sent?** The scheduler retries
  according to the current policy and leaves exhausted failures for faculty
  follow-up. Delivery is simulated until a real provider is configured.
- **What is the deployment blocker?** The available XAMPP Apache PHP 8.2
  runtime does not meet the PHP 8.4.1 minimum of the resolved Laravel 12.75
  host dependencies. Align the runtime and locked dependencies before
  deployment.
- **What evidence is not available?** There is no production capacity result,
  external user-acceptance sign-off, backup-restore drill, or real reminder
  provider.

## Final recommendation

Continue with the current architecture for a supervised prototype. Do not
deploy it as a production service until runtime compatibility, HTTPS/CORS,
secret management, monitored scheduling, real reminder delivery, backup
recovery, and representative load testing are complete. The Week 16 report
contains the deployment and rollback checklist.

## Limitations

- Local performance samples were small, localhost-only, and read-focused.
- The Flutter client keeps its bearer token in memory; reload requires signing
  in again.
- The demo database and accounts are not production fixtures.
- Automated and internal controlled tests do not establish end-user
  acceptance or accessibility compliance.
- No real email/SMS delivery integration or production hosting configuration
  is included.

## Maintenance handoff

Before any retained deployment, take and verify a database backup, apply
reviewed migrations without destructive reset, verify API health and role
boundaries, monitor scheduler execution and reminder failures, and keep the
Flutter Web build pointed at the intended HTTPS API. Follow the detailed
maintenance and rollback notes in the Week 16 and Week 17 reports.

## Contribution reflection (complete with your own details)

Do not submit this template unchanged. Replace the bracketed fields with your
own truthful details; no personal contribution has been assumed here.

- **Name:** [Your name]
- **My contribution:** [Describe the specific planning, implementation,
  testing, documentation, or presentation work you personally completed.]
- **Evidence I can explain:** [Name the code, test, design decision, or demo
  step you can discuss.]
- **Challenge and response:** [Describe one real challenge and how you
  addressed it.]
- **What I would improve next:** [State a concrete next step.]

## Suggested defense conclusion

The scheduler demonstrates a cross-platform client backed by centralized
authentication and transactional workflow rules. Controlled tests and a
browser walkthrough cover the core request lifecycle, while the readiness
reports identify the gaps that still prevent a production claim.

## Verification

- Flutter tests: 7 passed.
- `flutter analyze`: no issues.
- Flutter Web release build completed with
  `API_BASE_URL=https://api.example.invalid/api`; the placeholder is
  deliberately non-routable and must be replaced for deployment.
- Laravel tests: 22 passed with 75 assertions.
- OpenAPI lint: valid with no errors; two advisory warnings are documented in
  the Week 17 report.

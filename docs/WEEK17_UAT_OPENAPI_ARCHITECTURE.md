# Week 17 UAT, OpenAPI, and Architecture

## Outcome

The API contract is recorded in [`openapi.yaml`](openapi.yaml). It covers
health/readiness, student registration, sign-in and sign-out, role-protected
slots, consultations, wait-list actions, and faculty follow-up. Bearer
authentication, validation errors, authorization errors, and HTTPS
requirements are described alongside the operations.

The implementation was reviewed against `backend/routes/api.php`; response
schemas and role rules were also checked against the controllers and the
controlled UAT described below. `@redocly/cli lint` validated the document
using its recommended rules with no errors. It reports two advisories: there
is no license declaration because no project license was specified, and the
intentional local-development server URL is not a production endpoint.

## Controlled UAT record

This was an internal, controlled UAT using disposable local XAMPP MariaDB
fixtures. It is not a claim of acceptance by external students or faculty.

| Case | Expected result | Result |
| --- | --- | --- |
| Database readiness | `/api/health` reports ready when the database query succeeds. | Pass |
| Role boundary | A student cannot invoke faculty-only operations. | Pass; API returned 403 |
| Slot lifecycle | Faculty publishes a slot and a student books it. | Pass |
| Wait-list lifecycle | A second student joins the booked slot; cancelling the booking releases/promotes the next eligible student. | Pass |
| Faculty workflow | Faculty confirms the pending request and marks it completed. | Pass, including Flutter Web walkthrough |
| Student view | Student sees the request and its updated status after refresh. | Pass |
| Client layout and recovery | Empty lists refresh; a long faculty name does not break the 360 px layout. | Pass in Flutter widget tests |
| Cleanup | Temporary UAT users, tokens, slots, consultations, and wait-list rows are removed after evidence collection. | Pass; verified zero remaining fixture rows |

The API workflow and role cases were exercised against a local test fixture.
The Web walkthrough used the student and faculty fixture accounts created for
that purpose. Human end-user acceptance, production CORS/TLS, and third-party
reminder delivery were not part of this test.

## Architecture and data flow

```mermaid
flowchart LR
    U[Student or Faculty] --> C[Flutter Web / mobile client]
    C -->|JSON over HTTPS in production; bearer token| H[Laravel API]
    H --> T[HTTPS enforcement]
    T --> A[Sanctum authentication]
    A --> R[Role and ownership authorization]
    R --> V[Controllers and request validation]
    V --> S[Consultation domain service]
    S --> D[(MariaDB or SQLite)]
    J[Laravel scheduler] --> M[Reminder retry command]
    M --> D
    M --> N[Reminder channel]
    D --> F[Faculty Needs action view]
    F --> C
```

The Flutter client owns presentation and transient session state. Laravel is
the authority for identity, roles, ownership, scheduling rules, and workflow
transitions. Database transactions protect operations that reserve or release
slots and promote wait-list entries. The scheduler retries reminders and
records permanent delivery failures for faculty follow-up; the current
delivery channel is simulated and must be replaced before production.

### Key data relationships

- A faculty user owns many availability slots.
- A slot can have one active consultation and an ordered wait-list.
- A consultation belongs to one slot and one student.
- Reminder attempts and status are kept with the consultation so retries and
  faculty follow-up use the same source of truth.

## Architecture decision record

### ADR-01: Keep workflow authority in a Laravel JSON API

**Status:** Accepted for this prototype.

**Context:** The Flutter client must work across Web and mobile, while role
checks and slot/consultation transitions must not rely on client-side trust.

**Decision:** Use Laravel JSON endpoints with Sanctum bearer tokens. Enforce
role and ownership rules on the server and persist scheduler state in the
relational database.

**Alternatives considered:**

1. Put workflow rules in the Flutter client. Rejected because a modified client
   could bypass those rules and concurrent booking would be difficult to make
   reliable.
2. Use browser-only cookie sessions. Rejected for this prototype because the
   same API is intended for native Flutter clients as well as Web.
3. Use a hosted identity/workflow platform. Deferred because it adds external
   service and deployment dependencies not available for this assignment.

**Consequences:** One API contract serves both clients and centralizes
authorization. The deployment must protect bearer tokens with HTTPS, configure
the Web origin/CORS correctly, and provision faculty through the trusted
operator workflow. Client tokens are held in memory and are lost on reload.

## Alternatives and recommendation

Retain the Laravel + relational database + Flutter client for the next
prototype iteration: it fits the existing implementation and supports
transactional slot allocation. Do not treat the current local stack as
production-ready. Before deployment, run Laravel under a supported PHP runtime
for every web/worker process, set up HTTPS and a CORS allow-list, use managed
database backups, supervise the scheduler, integrate real reminder delivery,
and repeat testing with representative data and concurrent writes.

## Maintenance and known limitations

- Keep database changes additive where possible. Back up and verify the backup
  before running migrations; do not use `migrate:fresh` on retained data.
- The XAMPP Apache PHP 8.2 runtime is incompatible with the resolved Laravel
  12.75 requirements (PHP 8.4.1+). The local measurements used PHP 8.5 CLI;
  Apache deployment must be upgraded or dependencies/runtime aligned.
- Reminder delivery is simulated. Add a real provider, safe retry policy,
  idempotency, and operator monitoring before relying on notifications.
- No production environment, backup restore drill, formal SLO, or
  representative-load benchmark has been supplied.
- The API overlay needs a complete Laravel host with locked dependencies and
  Sanctum installation; it is not a standalone Composer project.

## Retest record

The Laravel suite passed with 22 tests and 75 assertions. The controlled API
UAT completed successfully and its disposable XAMPP rows were removed and
verified absent. `@redocly/cli lint docs/openapi.yaml` reported the contract
valid with no errors and the two advisories described above. Repeat the
OpenAPI route-parity check whenever a route, response shape, or role rule
changes.

# Project 13 – Faculty Consultation Scheduler · Week 13 (SA7) notes

## Workflow boundary
Student scope: availability publication → request → confirmation → reminder → rescheduling → completion → cancellation.
Out of scope for now: email/SMS provider, calendar sync, admin reports (optional, must not delay evidence).

## Trigger decisions
| Event | Trigger | Automation |
|---|---|---|
| Faculty publishes slot | HTTP POST /slots | Overlap (conflict) detection |
| Student requests slot | HTTP POST /slots/{id}/book | Slot lock + student time-conflict detection |
| Slot already booked | 409 SLOT_UNAVAILABLE | Student may join waiting list |
| Consultation cancelled / rescheduled away | HTTP POST | Slot released → first eligible waiting student auto-promoted, else slot reopens |
| Reminder due | Scheduler every minute (`consultations:send-reminders`) | Send reminder `reminder_lead_minutes` before start |

## Flutter Web screen flow
Login (demo user) → Slots (book / waitlist / publish) → Consultations (confirm / complete / cancel / reschedule) → Needs action (staff, failed reminders).

## API contract (summary)
Header: `X-User-Id` (temporary, replaced by token auth in Week 14). Errors: `{"error":{"code","message"}}`.
| Method | Path | Role | Success | Errors |
|---|---|---|---|---|
| GET | /slots | any | 200 list | 401 |
| POST | /slots | faculty | 201 | 401, 403, 409 SLOT_OVERLAP, 422 |
| POST | /slots/{id}/book | student | 201 | 409 SLOT_UNAVAILABLE / STUDENT_CONFLICT, 422 SLOT_IN_PAST |
| POST | /slots/{id}/waitlist | student | 201 | 409 SLOT_OPEN / ALREADY_WAITLISTED / ALREADY_BOOKED |
| GET | /consultations | any | 200 list | 401 |
| POST | /consultations/{id}/confirm | faculty | 200 | 403, 409 INVALID_STATE |
| POST | /consultations/{id}/complete | faculty | 200 | 403, 409 INVALID_STATE |
| POST | /consultations/{id}/cancel | student/faculty owner | 200 | 403, 409 INVALID_STATE |
| POST | /consultations/{id}/reschedule | student owner | 200 | 403, 409, 422 |
| GET | /attention | staff | 200 list | 403 |

## Retry and recovery policy
- Reminder delivery: up to 3 attempts, backoff 200 ms then 600 ms (config/consultation.php).
- Transient failure → retry. Permanent failure → stop immediately.
- After permanent failure or exhausted retries: `reminder_status = needs_human_action`, error log written, shown to staff in "Needs action".
- Client: GET requests retried up to 3× on network failure; POST never auto-retried (avoids duplicate bookings). Booking uses a DB transaction + row lock.

## Structured logs (storage/logs/laravel.log)
Events: slot.published, consultation.requested/confirmed/completed/cancelled/rescheduled, waitlist.joined/promoted/skipped, slot.released, reminder.failed/sent/needs_human_action. Context contains ids only (no names or emails).

## Required evidence – how to demonstrate
1. **Recovered transient failure:** book a slot as "Transient Student" → confirm as Prof. Reyes → `php artisan consultations:send-reminders --force` → log shows `reminder.failed` (attempt 1) then `reminder.sent` (attempt 2).
2. **Permanent failure routed to human:** same with "Permanent Student" → log shows `reminder.needs_human_action`; sign in as Program Staff → "Needs action" tab lists it.

## Maintainability note
All workflow rules are in `ConsultationService`; controllers only validate and delegate. Retry policy is in `ReminderService` + `config/consultation.php`, so changing attempts or backoff needs no code change. The channel (`ReminderChannel`) is the single place to swap in a real mail/SMS provider. `DemoUser` middleware is the single place to replace with Sanctum in Week 14.

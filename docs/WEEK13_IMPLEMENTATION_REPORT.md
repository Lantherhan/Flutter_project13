# Project 13 — Week 13 Implementation Report

**System:** Faculty Consultation Scheduler

**Week:** 13 — Automation Foundation (SA7)

**Date:** December 3, 2026

## Description

The Week 13 prototype provides a structured workflow for students to request faculty
consultations and for faculty to manage those requests. It adds automation for
appointment conflict checks, reminders, waiting lists, and release of cancelled or
rescheduled slots.

## Completed scope

- Detect overlapping faculty availability and overlapping active consultations for a student.
- Allow students to join a waiting list when a slot is already booked.
- When a booked slot is released, promote the first eligible waiting student; reopen the
  slot if no waiting student is eligible.
- Schedule reminders for confirmed consultations and retry transient delivery failures
  with configured backoff.
- Stop retrying permanent failures and show them in the staff **Needs action** screen.
- Reset reminder delivery state when a consultation is rescheduled.
- Write structured workflow logs with record identifiers, avoiding names and email addresses.
- Provide Flutter Web screens for demo sign-in, slots, consultations, and staff follow-up.

## Workflow and recovery

1. Faculty publishes availability. The API rejects overlapping slots.
2. A student requests an open slot. The API rejects unavailable slots and student time conflicts.
3. If the slot is booked, the student can join its waiting list.
4. On cancellation or rescheduling, the old slot is offered to the first eligible waiting
   student, or reopened.
5. The Laravel scheduler checks due reminders every minute. Transient errors are retried
   up to three attempts; a permanent error or exhausted retries becomes
   `needs_human_action` and is displayed to staff.

Reminder delivery in this Week 13 prototype is simulated by `ReminderChannel`; it does not
send real email or SMS. Authentication uses a demo user header and is planned to be
replaced in Week 14.

## Screenshot evidence

### Student slot board

![Student view of available consultation slots with booking actions](screenshots/week13-student-slots.png)

**Description:** A student sees faculty-published open slots and can request a consultation
from the slot list.

### Consultation reminder statuses

![Consultations showing a recovered reminder and a reminder requiring staff action](screenshots/week13-consultations.png)

**Description:** The consultation list shows one confirmed appointment with a delivered
reminder and another with `needs_human_action`, making the two recovery outcomes visible.

### Staff follow-up

![Staff Needs action screen showing the permanent reminder failure](screenshots/week13-staff-needs-action.png)

**Description:** The staff view identifies the student whose reminder could not be delivered
and instructs staff to contact the student manually.

## Verification

- Laravel feature suite: **12 tests passed**, including **10 scheduler workflow tests**.
- Flutter static analysis: **no issues found**.
- The reminder recovery example demonstrates a transient failure followed by success;
  the permanent failure example is routed to staff for manual action.

## Maintainability and next scope

Workflow rules are centralized in `backend/app/Services/ConsultationService.php`;
reminder retry settings live in `backend/config/consultation.php`. Week 14 covers real
authentication and security hardening. Week 15 covers broader Flutter and API testing.

See also [Week 13 trigger and API notes](WEEK13_NOTES.md).

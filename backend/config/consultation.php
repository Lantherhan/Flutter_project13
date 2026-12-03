<?php

return [
    // Reminder is due this many minutes before the slot starts.
    'reminder_lead_minutes' => 60,
    // Retry policy: max attempts and wait (ms) between attempts.
    'reminder_max_attempts' => 3,
    'reminder_backoff_ms' => [200, 600],
    'demo_reminder_failures' => (bool) env('CONSULTATION_DEMO_REMINDER_FAILURES', false),
];

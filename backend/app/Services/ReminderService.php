<?php

namespace App\Services;

use App\Models\Consultation;
use Illuminate\Support\Facades\Log;

/**
 * Retry and recovery policy:
 *  - transient failure  -> retry up to reminder_max_attempts with backoff
 *  - permanent failure  -> stop at once
 *  - retries exhausted / permanent -> reminder_status = needs_human_action (staff sees it in the UI)
 */
class ReminderService
{
    public function __construct(private ReminderChannel $channel) {}

    public function process(Consultation $c): void
    {
        $max = (int) config('consultation.reminder_max_attempts', 3);
        $backoff = config('consultation.reminder_backoff_ms', [200, 600]);

        for ($attempt = 1; $attempt <= $max; $attempt++) {
            $c->increment('reminder_attempts');
            try {
                $this->channel->send($c, $attempt);
                $c->update(['reminder_status' => 'sent', 'reminder_sent_at' => now()]);
                Log::info('reminder.sent', ['consultation_id' => $c->id, 'attempt' => $attempt]);
                return;
            } catch (ReminderChannelException $e) {
                Log::warning('reminder.failed', [
                    'consultation_id' => $c->id, 'attempt' => $attempt, 'transient' => $e->transient,
                ]);
                if (!$e->transient) {
                    break;
                }
                usleep(($backoff[$attempt - 1] ?? end($backoff) ?: 500) * 1000);
            }
        }

        $c->update(['reminder_status' => 'needs_human_action']);
        Log::error('reminder.needs_human_action', ['consultation_id' => $c->id]);
    }
}

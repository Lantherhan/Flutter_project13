<?php

namespace App\Services;

use App\Models\Consultation;
use Illuminate\Support\Facades\Log;

/**
 * Stand-in for a real mail/SMS provider (replace the body with Mail::to(...)->send(...)).
 * Demo behaviour, driven by the student's email:
 *   transient.*  -> fails on the 1st attempt, succeeds on the 2nd  (recovered transient failure)
 *   permanent.*  -> always fails                                   (routed for human action)
 */
class ReminderChannel
{
    public function send(Consultation $c, int $attempt): void
    {
        $email = (string) optional($c->student()->first())->getRawOriginal('email');

        if (str_starts_with($email, 'permanent.')) {
            throw new ReminderChannelException('Mailbox rejected (permanent).', false);
        }
        if (str_starts_with($email, 'transient.') && $attempt === 1) {
            throw new ReminderChannelException('Mail server timeout (transient).', true);
        }
        Log::info('reminder.dispatched', ['consultation_id' => $c->id, 'attempt' => $attempt]);
    }
}

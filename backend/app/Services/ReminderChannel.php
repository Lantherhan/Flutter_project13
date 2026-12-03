<?php

namespace App\Services;

use App\Models\Consultation;
use Illuminate\Support\Facades\Log;

class ReminderChannel
{
    public function send(Consultation $c, int $attempt): void
    {
        if (config('consultation.demo_reminder_failures')) {
            $email = (string) optional($c->student()->first())->getRawOriginal('email');
            if (str_starts_with($email, 'permanent.')) {
                throw new ReminderChannelException('Mailbox rejected (permanent).', false);
            }
            if (str_starts_with($email, 'transient.') && $attempt === 1) {
                throw new ReminderChannelException('Mail server timeout (transient).', true);
            }
        }

        Log::info('reminder.dispatched', ['consultation_id' => $c->id, 'attempt' => $attempt]);
    }
}

<?php

namespace App\Console\Commands;

use App\Models\Consultation;
use App\Services\ReminderService;
use Illuminate\Console\Command;

class SendReminders extends Command
{
    protected $signature = 'consultations:send-reminders {--force : Ignore reminder_at (for demos)}';
    protected $description = 'Send reminders for confirmed consultations that are due.';

    public function handle(ReminderService $service): int
    {
        $q = Consultation::where('status', 'confirmed')
            ->where('reminder_status', 'pending')
            ->whereHas('slot', fn ($s) => $s->where('starts_at', '>', now()));
        if (!$this->option('force')) {
            $q->where('reminder_at', '<=', now());
        }

        $count = 0;
        foreach ($q->get() as $c) {
            $service->process($c);
            $count++;
        }
        $this->info("Processed {$count} reminder(s).");
        return self::SUCCESS;
    }
}

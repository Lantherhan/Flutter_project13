<?php

use Illuminate\Support\Facades\Schedule;

// Reminder scheduling trigger: runs every minute, never overlaps itself.
// In development run:  php artisan schedule:work
Schedule::command('consultations:send-reminders')->everyMinute()->withoutOverlapping();

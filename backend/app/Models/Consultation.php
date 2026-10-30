<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Consultation extends Model
{
    // status: pending | confirmed | completed | cancelled
    // reminder_status: pending | sent | needs_human_action
    protected $fillable = [
        'slot_id', 'student_id', 'topic', 'status', 'cancelled_by',
        'reminder_at', 'reminder_status', 'reminder_attempts', 'reminder_sent_at',
    ];
    protected $casts = ['reminder_at' => 'datetime', 'reminder_sent_at' => 'datetime'];

    public function slot() { return $this->belongsTo(Slot::class); }
    public function student() { return $this->belongsTo(User::class, 'student_id'); }
}

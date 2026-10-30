<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Slot extends Model
{
    // status: open | booked
    protected $fillable = ['faculty_id', 'starts_at', 'ends_at', 'status'];
    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime'];

    public function faculty() { return $this->belongsTo(User::class, 'faculty_id'); }
    public function consultations() { return $this->hasMany(Consultation::class); }
    public function waitlist() { return $this->hasMany(WaitlistEntry::class); }
}

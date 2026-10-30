<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WaitlistEntry extends Model
{
    // status: waiting | promoted | removed
    protected $fillable = ['slot_id', 'student_id', 'status'];
}

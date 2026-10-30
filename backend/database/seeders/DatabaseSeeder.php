<?php

namespace Database\Seeders;

use App\Models\Slot;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $faculty = User::create(['name' => 'Prof. Reyes', 'email' => 'reyes@example.com', 'password' => 'password', 'role' => 'faculty']);
        User::create(['name' => 'Ana Student', 'email' => 'ana@example.com', 'password' => 'password', 'role' => 'student']);
        User::create(['name' => 'Ben Student', 'email' => 'ben@example.com', 'password' => 'password', 'role' => 'student']);
        // Demo accounts for the reminder retry policy:
        User::create(['name' => 'Transient Student', 'email' => 'transient.student@example.com', 'password' => 'password', 'role' => 'student']);
        User::create(['name' => 'Permanent Student', 'email' => 'permanent.student@example.com', 'password' => 'password', 'role' => 'student']);
        User::create(['name' => 'Program Staff', 'email' => 'staff@example.com', 'password' => 'password', 'role' => 'staff']);

        foreach ([1, 2, 3] as $i) {
            $start = now()->addDay()->setTime(8 + $i, 0);
            Slot::create(['faculty_id' => $faculty->id, 'starts_at' => $start, 'ends_at' => $start->copy()->addMinutes(30), 'status' => 'open']);
        }
    }
}

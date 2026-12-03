<?php

namespace Database\Seeders;

use App\Models\Slot;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $faculty = User::where('role', User::ROLE_FACULTY)->first();
        if (!$faculty || Slot::exists()) {
            return;
        }

        foreach ([1, 2, 3] as $i) {
            $start = now()->addDay()->setTime(8 + $i, 0);
            Slot::create(['faculty_id' => $faculty->id, 'starts_at' => $start, 'ends_at' => $start->copy()->addMinutes(30), 'status' => 'open']);
        }
    }
}

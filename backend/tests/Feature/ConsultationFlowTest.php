<?php

namespace Tests\Feature;

use App\Models\Consultation;
use App\Models\Slot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsultationFlowTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $name): User
    {
        return User::create(['name' => $name, 'email' => "$name@example.com", 'password' => 'secret', 'role' => $role]);
    }

    private function as(User $u)
    {
        app('auth')->forgetGuards();
        $token = $u->createToken('feature-test')->plainTextToken;
        return $this->withHeaders(['Authorization' => "Bearer $token", 'Accept' => 'application/json']);
    }

    private function slot(User $faculty, int $hours = 24): Slot
    {
        $start = now()->addHours($hours);
        return Slot::create(['faculty_id' => $faculty->id, 'starts_at' => $start, 'ends_at' => $start->copy()->addMinutes(30), 'status' => 'open']);
    }

    public function test_overlapping_slot_is_rejected(): void
    {
        $f = $this->user('faculty', 'f1');
        $s = $this->slot($f);
        $this->as($f)->postJson('/api/slots', [
            'starts_at' => $s->starts_at->copy()->addMinutes(10)->toIso8601String(),
            'ends_at' => $s->ends_at->copy()->addMinutes(10)->toIso8601String(),
        ])->assertStatus(409)->assertJsonPath('error.code', 'SLOT_OVERLAP');
    }

    public function test_student_cannot_publish_slots(): void
    {
        $st = $this->user('student', 's1');
        $this->as($st)->postJson('/api/slots', [])->assertStatus(403);
    }

    public function test_consultation_lists_are_scoped_to_the_authenticated_user(): void
    {
        $facultyOne = $this->user('faculty', 'f1');
        $facultyTwo = $this->user('faculty', 'f2');
        $studentOne = $this->user('student', 's1');
        $studentTwo = $this->user('student', 's2');
        $slotOne = $this->slot($facultyOne);
        $slotTwo = $this->slot($facultyTwo);

        $consultationOne = $this->as($studentOne)
            ->postJson("/api/slots/{$slotOne->id}/book")
            ->assertCreated()->json('id');
        $consultationTwo = $this->as($studentTwo)
            ->postJson("/api/slots/{$slotTwo->id}/book")
            ->assertCreated()->json('id');

        $this->as($studentOne)->getJson('/api/consultations')
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $consultationOne);
        $this->as($facultyOne)->getJson('/api/consultations')
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $consultationOne);
        $this->as($facultyTwo)->getJson('/api/consultations')
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $consultationTwo);
    }

    public function test_missing_user_is_unauthenticated(): void
    {
        $this->getJson('/api/slots')->assertStatus(401);
    }

    public function test_invalid_input_is_422(): void
    {
        $f = $this->user('faculty', 'f1');
        $this->as($f)->postJson('/api/slots', ['starts_at' => 'nope'])->assertStatus(422);
    }

    public function test_double_booking_conflicts_and_waitlist_gets_released_slot(): void
    {
        $f = $this->user('faculty', 'f1');
        $a = $this->user('student', 'a');
        $b = $this->user('student', 'b');
        $slot = $this->slot($f);

        $id = $this->as($a)->postJson("/api/slots/{$slot->id}/book")->assertStatus(201)->json('id');
        $this->as($b)->postJson("/api/slots/{$slot->id}/book")
            ->assertStatus(409)->assertJsonPath('error.code', 'SLOT_UNAVAILABLE');
        $this->as($b)->postJson("/api/slots/{$slot->id}/waitlist")->assertStatus(201);

        $this->as($a)->postJson("/api/consultations/$id/cancel")->assertOk();

        $this->assertDatabaseHas('consultations', ['slot_id' => $slot->id, 'student_id' => $b->id, 'status' => 'pending']);
        $this->assertSame('booked', $slot->fresh()->status);
    }

    public function test_cancel_without_waitlist_reopens_slot(): void
    {
        $f = $this->user('faculty', 'f1');
        $a = $this->user('student', 'a');
        $slot = $this->slot($f);
        $id = $this->as($a)->postJson("/api/slots/{$slot->id}/book")->json('id');
        $this->as($a)->postJson("/api/consultations/$id/cancel")->assertOk();
        $this->assertSame('open', $slot->fresh()->status);
    }

    public function test_student_time_conflict_is_rejected(): void
    {
        $f1 = $this->user('faculty', 'f1');
        $f2 = $this->user('faculty', 'f2');
        $a = $this->user('student', 'a');
        $s1 = $this->slot($f1);
        $s2 = $this->slot($f2); // same time, other faculty
        $this->as($a)->postJson("/api/slots/{$s1->id}/book")->assertStatus(201);
        $this->as($a)->postJson("/api/slots/{$s2->id}/book")
            ->assertStatus(409)->assertJsonPath('error.code', 'STUDENT_CONFLICT');
    }

    public function test_rescheduling_resets_reminder_delivery_state_and_releases_old_slot(): void
    {
        $f = $this->user('faculty', 'f1');
        $student = $this->user('student', 's1');
        $oldSlot = $this->slot($f);
        $newSlot = $this->slot($f, 26);
        $id = $this->as($student)->postJson("/api/slots/{$oldSlot->id}/book")->json('id');

        Consultation::findOrFail($id)->update([
            'status' => 'confirmed',
            'reminder_status' => 'sent',
            'reminder_attempts' => 1,
            'reminder_sent_at' => now()->subHour(),
        ]);

        $this->as($student)->postJson("/api/consultations/$id/reschedule", [
            'new_slot_id' => $newSlot->id,
        ])->assertOk()->assertJsonPath('status', 'pending');

        $this->assertDatabaseHas('consultations', [
            'id' => $id,
            'slot_id' => $newSlot->id,
            'status' => 'pending',
            'reminder_status' => 'pending',
            'reminder_attempts' => 0,
            'reminder_sent_at' => null,
        ]);
        $this->assertSame('open', $oldSlot->fresh()->status);
        $this->assertSame('booked', $newSlot->fresh()->status);
    }

    public function test_confirm_complete_flow_and_wrong_faculty_forbidden(): void
    {
        $f = $this->user('faculty', 'f1');
        $other = $this->user('faculty', 'f2');
        $a = $this->user('student', 'a');
        $slot = $this->slot($f);
        $id = $this->as($a)->postJson("/api/slots/{$slot->id}/book")->json('id');

        $this->as($other)->postJson("/api/consultations/$id/confirm")->assertStatus(403);
        $this->as($f)->postJson("/api/consultations/$id/complete")->assertStatus(409); // not confirmed yet
        $this->as($f)->postJson("/api/consultations/$id/confirm")->assertOk()->assertJsonPath('status', 'confirmed');
        $this->as($f)->postJson("/api/consultations/$id/complete")->assertOk()->assertJsonPath('status', 'completed');
    }

    public function test_reminder_recovers_from_transient_and_routes_permanent_failure(): void
    {
        $f = $this->user('faculty', 'f1');
        $t = User::create(['name' => 't', 'email' => 'transient.x@example.com', 'password' => 'x', 'role' => 'student']);
        $p = User::create(['name' => 'p', 'email' => 'permanent.x@example.com', 'password' => 'x', 'role' => 'student']);
        $s1 = $this->slot($f, 24);
        $s2 = $this->slot($f, 26);
        $c1 = $this->as($t)->postJson("/api/slots/{$s1->id}/book")->json('id');
        $c2 = $this->as($p)->postJson("/api/slots/{$s2->id}/book")->json('id');
        $this->as($f)->postJson("/api/consultations/$c1/confirm");
        $this->as($f)->postJson("/api/consultations/$c2/confirm");

        config(['consultation.demo_reminder_failures' => true]);
        $this->artisan('consultations:send-reminders', ['--force' => true])->assertSuccessful();

        $this->assertDatabaseHas('consultations', ['id' => $c1, 'reminder_status' => 'sent', 'reminder_attempts' => 2]);
        $this->assertDatabaseHas('consultations', ['id' => $c2, 'reminder_status' => 'needs_human_action', 'reminder_attempts' => 1]);
    }
}

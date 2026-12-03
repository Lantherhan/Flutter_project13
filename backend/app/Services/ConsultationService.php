<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Consultation;
use App\Models\Slot;
use App\Models\User;
use App\Models\WaitlistEntry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * All workflow rules live here so controllers stay thin (maintainability).
 * Logs are structured (ids only, no names/emails) = data minimization.
 */
class ConsultationService
{
    private const ACTIVE = ['pending', 'confirmed'];

    /** Faculty publishes availability. Conflict detection: no overlapping slots. */
    public function publishSlot(User $faculty, Carbon $start, Carbon $end): Slot
    {
        $overlap = Slot::where('faculty_id', $faculty->id)
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start)
            ->exists();
        if ($overlap) {
            throw new ApiException('SLOT_OVERLAP', 'You already published a slot that overlaps this time.', 409);
        }
        $slot = Slot::create([
            'faculty_id' => $faculty->id, 'starts_at' => $start, 'ends_at' => $end, 'status' => 'open',
        ]);
        Log::info('slot.published', ['slot_id' => $slot->id, 'faculty_id' => $faculty->id]);
        return $slot;
    }

    /** Student requests a slot. */
    public function book(Slot $slot, User $student, ?string $topic): Consultation
    {
        return DB::transaction(function () use ($slot, $student, $topic) {
            $slot = Slot::lockForUpdate()->findOrFail($slot->id);
            $this->assertBookable($slot);
            return $this->createConsultation($slot, $student->id, $topic);
        });
    }

    public function joinWaitlist(Slot $slot, User $student): WaitlistEntry
    {
        if ($slot->status === 'open') {
            throw new ApiException('SLOT_OPEN', 'This slot is still open. Please book it directly.', 409);
        }
        $holds = Consultation::where('slot_id', $slot->id)->where('student_id', $student->id)
            ->whereIn('status', self::ACTIVE)->exists();
        if ($holds) {
            throw new ApiException('ALREADY_BOOKED', 'You already hold this slot.', 409);
        }
        $dup = WaitlistEntry::where('slot_id', $slot->id)->where('student_id', $student->id)
            ->where('status', 'waiting')->exists();
        if ($dup) {
            throw new ApiException('ALREADY_WAITLISTED', 'You are already on the waiting list.', 409);
        }
        $entry = WaitlistEntry::create(['slot_id' => $slot->id, 'student_id' => $student->id, 'status' => 'waiting']);
        Log::info('waitlist.joined', ['slot_id' => $slot->id, 'student_id' => $student->id]);
        return $entry;
    }

    public function confirm(Consultation $c, User $faculty): Consultation
    {
        $this->assertFacultyOwns($c, $faculty);
        $this->assertStatus($c, ['pending'], 'Only pending requests can be confirmed.');
        $c->update(['status' => 'confirmed']);
        Log::info('consultation.confirmed', ['consultation_id' => $c->id]);
        return $c;
    }

    public function complete(Consultation $c, User $faculty): Consultation
    {
        $this->assertFacultyOwns($c, $faculty);
        $this->assertStatus($c, ['confirmed'], 'Only confirmed consultations can be completed.');
        $c->update(['status' => 'completed']);
        Log::info('consultation.completed', ['consultation_id' => $c->id]);
        return $c;
    }

    /** Student or the slot's faculty cancels; the slot is released / given to the waiting list. */
    public function cancel(Consultation $c, User $actor): Consultation
    {
        $c->loadMissing('slot');
        if ($actor->id !== $c->student_id && $actor->id !== $c->slot->faculty_id) {
            throw new ApiException('FORBIDDEN', 'You cannot cancel this consultation.', 403);
        }
        $this->assertStatus($c, self::ACTIVE, 'This consultation can no longer be cancelled.');

        DB::transaction(function () use ($c, $actor) {
            $c->update(['status' => 'cancelled', 'cancelled_by' => $actor->role]);
            Log::info('consultation.cancelled', ['consultation_id' => $c->id, 'by' => $actor->role]);
            $this->releaseSlot($c->slot);
        });
        return $c;
    }

    public function reschedule(Consultation $c, Slot $newSlot, User $student): Consultation
    {
        $c->loadMissing('slot');
        if ($c->student_id !== $student->id) {
            throw new ApiException('FORBIDDEN', 'This is not your consultation.', 403);
        }
        $this->assertStatus($c, self::ACTIVE, 'This consultation can no longer be rescheduled.');
        if ($newSlot->id === $c->slot_id) {
            throw new ApiException('SAME_SLOT', 'Please choose a different slot.', 422);
        }

        return DB::transaction(function () use ($c, $newSlot, $student) {
            $newSlot = Slot::lockForUpdate()->findOrFail($newSlot->id);
            $this->assertBookable($newSlot);
            $this->assertStudentFree($newSlot, $student->id, $c->id);

            $old = $c->slot;
            $c->update([
                'slot_id' => $newSlot->id,
                'status' => 'pending',
                'reminder_at' => $this->reminderTime($newSlot),
                'reminder_status' => 'pending',
                'reminder_attempts' => 0,
                'reminder_sent_at' => null,
            ]);
            $newSlot->update(['status' => 'booked']);
            Log::info('consultation.rescheduled', ['consultation_id' => $c->id, 'from' => $old->id, 'to' => $newSlot->id]);
            $this->releaseSlot($old);
            return $c;
        });
    }

    // ---------------------------------------------------------------- helpers

    /** Release a slot: give it to the first eligible waiting student, else reopen it. */
    private function releaseSlot(Slot $slot): void
    {
        $entries = WaitlistEntry::where('slot_id', $slot->id)->where('status', 'waiting')->orderBy('id')->get();
        foreach ($entries as $entry) {
            try {
                $this->createConsultation($slot, $entry->student_id, null);
                $entry->update(['status' => 'promoted']);
                Log::info('waitlist.promoted', ['slot_id' => $slot->id, 'student_id' => $entry->student_id]);
                return;
            } catch (ApiException $e) {
                $entry->update(['status' => 'removed']);
                Log::warning('waitlist.skipped', ['slot_id' => $slot->id, 'student_id' => $entry->student_id, 'reason' => $e->errorCode]);
            }
        }
        $slot->update(['status' => 'open']);
        Log::info('slot.released', ['slot_id' => $slot->id]);
    }

    private function createConsultation(Slot $slot, int $studentId, ?string $topic): Consultation
    {
        $this->assertStudentFree($slot, $studentId, null);
        $slot->update(['status' => 'booked']);
        $c = Consultation::create([
            'slot_id' => $slot->id,
            'student_id' => $studentId,
            'topic' => $topic,
            'status' => 'pending',
            'reminder_at' => $this->reminderTime($slot),
            'reminder_status' => 'pending',
        ]);
        Log::info('consultation.requested', ['consultation_id' => $c->id, 'slot_id' => $slot->id]);
        return $c;
    }

    private function assertBookable(Slot $slot): void
    {
        if ($slot->starts_at->isPast()) {
            throw new ApiException('SLOT_IN_PAST', 'This slot has already started.', 422);
        }
        if ($slot->status !== 'open') {
            throw new ApiException('SLOT_UNAVAILABLE', 'This slot is already booked. You can join the waiting list.', 409, ['can_waitlist' => true]);
        }
    }

    /** Conflict detection for the student: no overlapping active consultations. */
    private function assertStudentFree(Slot $slot, int $studentId, ?int $ignoreConsultationId): void
    {
        $q = Consultation::where('student_id', $studentId)
            ->whereIn('status', self::ACTIVE)
            ->whereHas('slot', fn ($s) => $s->where('starts_at', '<', $slot->ends_at)->where('ends_at', '>', $slot->starts_at));
        if ($ignoreConsultationId) {
            $q->where('id', '!=', $ignoreConsultationId);
        }
        if ($q->exists()) {
            throw new ApiException('STUDENT_CONFLICT', 'You already have a consultation at that time.', 409);
        }
    }

    private function assertFacultyOwns(Consultation $c, User $faculty): void
    {
        $c->loadMissing('slot');
        if ($c->slot->faculty_id !== $faculty->id) {
            throw new ApiException('FORBIDDEN', 'This consultation belongs to another faculty member.', 403);
        }
    }

    private function assertStatus(Consultation $c, array $allowed, string $message): void
    {
        if (!in_array($c->status, $allowed, true)) {
            throw new ApiException('INVALID_STATE', $message, 409);
        }
    }

    private function reminderTime(Slot $slot): Carbon
    {
        return $slot->starts_at->copy()->subMinutes((int) config('consultation.reminder_lead_minutes', 60));
    }
}

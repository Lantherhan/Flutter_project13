<?php

namespace App\Http\Controllers;

use App\Models\Consultation;
use App\Models\Slot;
use App\Models\User;
use App\Services\ConsultationService;
use Illuminate\Http\Request;

class ConsultationController extends Controller
{
    private const WITH = ['slot.faculty:id,name', 'student:id,name'];

    public function __construct(private ConsultationService $service) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $q = Consultation::with(self::WITH)->latest('id');
        if ($user->role === 'student') {
            $q->where('student_id', $user->id);
        } elseif ($user->role === 'faculty') {
            $q->whereHas('slot', fn ($s) => $s->where('faculty_id', $user->id));
        }
        return $q->get();
    }

    public function confirm(Request $request, Consultation $consultation)
    {
        return $this->service->confirm($consultation, $request->user())->load(self::WITH);
    }

    public function complete(Request $request, Consultation $consultation)
    {
        return $this->service->complete($consultation, $request->user())->load(self::WITH);
    }

    public function cancel(Request $request, Consultation $consultation)
    {
        return $this->service->cancel($consultation, $request->user())->load(self::WITH);
    }

    public function reschedule(Request $request, Consultation $consultation)
    {
        $data = $request->validate(['new_slot_id' => ['required', 'integer', 'exists:slots,id']]);
        $c = $this->service->reschedule($consultation, Slot::findOrFail($data['new_slot_id']), $request->user());
        return $c->load(self::WITH);
    }

    /** Staff: reminders that failed permanently and need a human. */
    public function attention(Request $request)
    {
        $query = Consultation::with(self::WITH)->where('reminder_status', 'needs_human_action');
        if ($request->user()->role === User::ROLE_FACULTY) {
            $query->whereHas('slot', fn ($s) => $s->where('faculty_id', $request->user()->id));
        }
        return $query->latest('id')->get();
    }
}

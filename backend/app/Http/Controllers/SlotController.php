<?php

namespace App\Http\Controllers;

use App\Models\Slot;
use App\Services\ConsultationService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SlotController extends Controller
{
    public function __construct(private ConsultationService $service) {}

    /** Faculty: own slots. Others: all future slots (open and booked). */
    public function index(Request $request)
    {
        $user = $request->user();
        $q = Slot::with('faculty:id,name')->orderBy('starts_at');
        if ($user->role === 'faculty') {
            $q->where('faculty_id', $user->id);
        } else {
            $q->where('starts_at', '>', now());
        }
        return $q->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ]);
        $slot = $this->service->publishSlot($request->user(), Carbon::parse($data['starts_at']), Carbon::parse($data['ends_at']));
        return response()->json($slot->load('faculty:id,name'), 201);
    }

    public function book(Request $request, Slot $slot)
    {
        $data = $request->validate(['topic' => ['nullable', 'string', 'max:120']]);
        $c = $this->service->book($slot, $request->user(), $data['topic'] ?? null);
        return response()->json($c->load(['slot.faculty:id,name', 'student:id,name']), 201);
    }

    public function waitlist(Request $request, Slot $slot)
    {
        $entry = $this->service->joinWaitlist($slot, $request->user());
        return response()->json($entry, 201);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDoctorRequest;
use App\Models\Doctor;
use App\Models\GamePlay;
use App\Models\MatchItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DoctorController extends Controller
{
    /**
     * Resolve the currently registered doctor from session.
     */
    private function resolveActiveDoctor(Request $request): ?Doctor
    {
        $doctorId = $request->session()->get('active_doctor_id');

        if (! $doctorId) {
            return null;
        }

        return Doctor::find($doctorId);
    }

    /**
     * Show the doctor registration form.
     */
    public function create(): View
    {
        return view('doctors.create');
    }

    /**
     * Store a newly registered doctor and proceed to the Pharma Match Game.
     */
    public function store(StoreDoctorRequest $request): RedirectResponse
    {
        $doctor = Doctor::create($request->validated());

        $request->session()->put('active_doctor_id', $doctor->id);

        return redirect()
            ->route('game.play')
            ->with('success', 'Registration complete! Start the Pharma Match Challenge.');
    }

    /**
     * Display the Pharma Match Game for the registered doctor.
     */
    public function play(Request $request): View|RedirectResponse
    {
        $doctor = $this->resolveActiveDoctor($request);

        if (! $doctor) {
            return redirect()
                ->route('doctors.create')
                ->withErrors(['doctor_name' => 'Please complete doctor registration first.']);
        }

        return view('welcome', [
            'doctor' => $doctor,
            'matchPairs' => MatchItem::getActiveForGame(),
        ]);
    }

    /**
     * Save the completed game score, attempts, and duration for the active doctor.
     */
    public function submit(Request $request): JsonResponse
    {
        $doctor = $this->resolveActiveDoctor($request);

        if (! $doctor) {
            return response()->json([
                'success' => false,
                'message' => 'Session expired. Please register again.',
                'redirect' => route('doctors.create'),
            ], 422);
        }

        $validated = $request->validate([
            'score' => ['required', 'integer', 'min:0', 'max:99999'],
            'attempts' => ['required', 'integer', 'min:0', 'max:99999'],
            'time_taken_seconds' => ['required', 'integer', 'min:0', 'max:86400'],
        ]);

        $completedAt = now();

        $playNumber = DB::transaction(function () use ($doctor, $validated, $completedAt): int {
            $nextPlayNumber = ((int) $doctor->gamePlays()->max('play_number')) + 1;

            GamePlay::create([
                'doctor_id' => $doctor->id,
                'play_number' => $nextPlayNumber,
                'score' => (int) $validated['score'],
                'attempts' => (int) $validated['attempts'],
                'time_taken_seconds' => (int) $validated['time_taken_seconds'],
                'completed_at' => $completedAt,
            ]);

            $doctor->update([
                'score' => (int) $validated['score'],
                'attempts' => (int) $validated['attempts'],
                'time_taken_seconds' => (int) $validated['time_taken_seconds'],
                'game_completed_at' => $completedAt,
            ]);

            return $nextPlayNumber;
        });

        return response()->json([
            'success' => true,
            'message' => 'Game result saved successfully!',
            'play_number' => $playNumber,
            'formatted_time' => $doctor->formatted_duration,
        ]);
    }
}

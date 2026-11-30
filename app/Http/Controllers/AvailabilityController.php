<?php

namespace App\Http\Controllers;

use App\Models\Availability;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AvailabilityController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'recurring' => ['nullable', 'boolean'],
            'weekday' => ['required_if:recurring,1', 'nullable', 'integer', 'between:1,7'],
            'date' => ['required_unless:recurring,1', 'nullable', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ]);
        $data['recurring'] = $request->boolean('recurring');
        $data['weekday'] = $data['recurring'] ? (int) $data['weekday'] : null;
        $data['date'] = $data['recurring'] ? null : $data['date'];
        $request->user()->availabilities()->create($data);
        return back()->with('status', 'Your availability is on the calendar.');
    }

    public function destroy(Availability $availability): RedirectResponse
    {
        abort_unless($availability->user_id === auth()->id(), 403);
        $availability->delete();
        return back()->with('status', 'Availability removed.');
    }
}

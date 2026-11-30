<?php

namespace App\Http\Controllers;

use App\Models\Availability;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate(['week' => ['nullable', 'date_format:Y-m-d']]);
        $weekStart = isset($validated['week']) ? CarbonImmutable::parse($validated['week'])->startOfWeek() : CarbonImmutable::now()->startOfWeek();
        $previousWeek = $weekStart->subWeek()->format('Y-m-d');
        $nextWeek = $weekStart->addWeek()->format('Y-m-d');
        $users = User::with('availabilities')->orderBy('id')->get();
        $days = [];
        for ($offset = 0; $offset < 7; $offset++) {
            $date = $weekStart->addDays($offset);
            $periods = $users->map(fn (User $user) => $user->availabilities
                ->filter(fn (Availability $a) => $a->recurring ? (int) $a->weekday === $date->dayOfWeekIso : $a->date?->isSameDay($date))
                ->map(fn (Availability $a) => [$a->start_time, $a->end_time])->values()->all())->all();
            $days[] = ['date' => $date, 'slots' => $this->overlaps($periods)];
        }
        return view('dashboard', compact('users', 'days', 'previousWeek', 'nextWeek'));
    }

    /** @param array<int, array<int, array{0:string,1:string}>> $periods */
    private function overlaps(array $periods): array
    {
        if (count($periods) < 2) return [];
        $slots = $periods[0];
        foreach (array_slice($periods, 1) as $personPeriods) {
            $overlaps = [];
            foreach ($slots as [$start, $end]) {
                foreach ($personPeriods as [$otherStart, $otherEnd]) {
                    $from = max($start, $otherStart);
                    $to = min($end, $otherEnd);
                    if ($from < $to) $overlaps[] = [$from, $to];
                }
            }
            $slots = $overlaps;
        }
        $recommendations = [];
        foreach ($slots as [$start, $end]) {
            $cursor = CarbonImmutable::createFromFormat('H:i:s', strlen($start) === 5 ? "$start:00" : $start);
            $finish = CarbonImmutable::createFromFormat('H:i:s', strlen($end) === 5 ? "$end:00" : $end);
            while ($cursor->addHour() <= $finish) {
                $recommendations[] = $cursor->format('H:i');
                $cursor = $cursor->addHour();
            }
        }
        sort($recommendations);
        return array_values(array_unique($recommendations));
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\{Holiday, WeekendRule};
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;

class CalenderController extends Controller
{
    //

    public function index(Request $request) {

        $this->ensureDefaultWeekendRules();

        $year = (int) $request->input('year', now()->year);

        $weekendRules = WeekendRule::orderBy('day_of_week')->get();

        $holidays = Holiday::query()
            ->whereYear('holiday_date', $year)
            ->orderBy('holiday_date')
            ->get();

        $years = Holiday::query()
            ->selectRaw('YEAR(holiday_date) as yr')
            ->distinct()
            ->orderByDesc('yr')
            ->pluck('yr');

        if (!$years->contains(now()->year)) {
            $years->prepend(now()->year);
        }

        return view('settings.calender.index', compact(
            'weekendRules',
            'holidays',
            'year',
            'years'
        ));
    }

    public function updateWeekends(Request $request)
    {
        $this->ensureDefaultWeekendRules();

        $selectedDays = collect($request->input('weekend_days', []))
            ->map(fn ($d) => (int) $d)
            ->filter(fn ($d) => $d >= 0 && $d <= 6)
            ->unique()
            ->values()
            ->all();

        WeekendRule::query()->update(['is_weekend' => false]);

        if (!empty($selectedDays)) {
            WeekendRule::whereIn('day_of_week', $selectedDays)
                ->update(['is_weekend' => true]);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Weekend rules updated successfully.',
        ]);
    }

    public function storeHoliday(Request $request)
    {
        $validated = $request->validate([
            'holiday_date' => ['required', 'date', 'unique:holidays,holiday_date'],
            'title'        => ['required', 'string', 'max:150'],
            'is_active'    => ['nullable', 'boolean'],
        ]);

        Holiday::create([
            'holiday_date' => $validated['holiday_date'],
            'title'        => trim($validated['title']),
            'is_active'    => $request->boolean('is_active', true),
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Holiday added successfully.',
        ]);
    }

    public function updateHoliday(Request $request, Holiday $holiday)
    {
        $validated = $request->validate([
            'holiday_date' => [
                'required',
                'date',
                Rule::unique('holidays', 'holiday_date')->ignore($holiday->id),
            ],
            'title' => ['required', 'string', 'max:150'],
        ]);

        $holiday->update([
            'holiday_date' => $validated['holiday_date'],
            'title'        => trim($validated['title']),
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Holiday updated successfully.',
        ]);
    }

    public function toggleHoliday(Holiday $holiday)
    {
        $holiday->update([
            'is_active' => !$holiday->is_active,
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Holiday status updated.',
        ]);
    }

    

    private function ensureDefaultWeekendRules(): void
    {
        if (WeekendRule::count() === 7) {
            return;
        }

        $days = [
            0 => ['day_name' => 'Sunday',    'is_weekend' => true],
            1 => ['day_name' => 'Monday',    'is_weekend' => false],
            2 => ['day_name' => 'Tuesday',   'is_weekend' => false],
            3 => ['day_name' => 'Wednesday', 'is_weekend' => false],
            4 => ['day_name' => 'Thursday',  'is_weekend' => false],
            5 => ['day_name' => 'Friday',    'is_weekend' => false],
            6 => ['day_name' => 'Saturday',  'is_weekend' => false],
        ];

        foreach ($days as $dayOfWeek => $data) {
            WeekendRule::firstOrCreate(
                ['day_of_week' => $dayOfWeek],
                $data
            );
        }
    }

}

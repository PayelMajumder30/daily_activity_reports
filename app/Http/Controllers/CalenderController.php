<?php

namespace App\Http\Controllers;

use App\Models\{Holiday, WeekendRule};
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;

class CalenderController extends Controller
{
    //

    public function index(Request $request) {

        // $this->ensureDefaultWeekendRules();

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

        return view('settings.calender.index', compact('weekendRules', 'holidays', 'year', 'years')); 
    }

    public function updateWeekends(Request $request)
    {
        // $this->ensureDefaultWeekendRules();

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

        $activeDayNames = WeekendRule::where('is_weekend', true)
            ->orderBy('day_of_week')
            ->pluck('day_name')
            ->implode(', ');

        eventLog(
            'Updated',
            'Calendar',
            'Updated weekend rules. Active weekend days: ' . ($activeDayNames ?: 'None') . ' by user ID: ' . auth()->id()
        );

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

        $holiday = Holiday::create([
            'holiday_date' => $validated['holiday_date'],
            'title'        => trim($validated['title']),
            'is_active'    => $request->boolean('is_active', true),
        ]);

        eventLog(
            'Created',
            'Calendar',
            "Added holiday '{$holiday->title}' on {$holiday->holiday_date->format('d/m/Y')} (ID: {$holiday->id}) by user ID: " . auth()->id()
        );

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

        $oldDate  = $holiday->holiday_date->format('d/m/Y');
        $oldTitle = $holiday->title;

        $holiday->update([
            'holiday_date' => $validated['holiday_date'],
            'title'        => trim($validated['title']),
        ]);

        $newDate  = $holiday->holiday_date->format('d/m/Y');
        $newTitle = $holiday->title;

        eventLog(
            'Updated',
            'Calendar',
            "Updated holiday ID {$holiday->id} from '{$oldTitle}' ({$oldDate}) to '{$newTitle}' ({$newDate}) by user ID: " . auth()->id()
        );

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


}

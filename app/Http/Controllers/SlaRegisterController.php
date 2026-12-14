<?php

namespace App\Http\Controllers;

use App\Models\{IncidentIssueRegister, IncidentSlaRegister};
use App\Services\SlaCalculatorService;
use Illuminate\Http\Request;

class SlaRegisterController extends Controller
{
    public function index(Request $request, SlaCalculatorService $slaCalculator)
    {
        $query = IncidentIssueRegister::query()
            ->with(['supportUser:id,name', 'category:id,title'])
            ->where('status', 'Close');

        if ($request->filled('priority')) {
            $query->where('priority_status', $request->input('priority'));
        }

        if ($request->filled('search')) {
            $search = trim($request->input('search'));

            $query->where(function ($q) use ($search) {
                $q->where('call_id', 'like', "%{$search}%")
                    ->orWhereHas('supportUser', fn ($u) => $u->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('category', fn ($c) => $c->where('title', 'like', "%{$search}%"));
            });
        }

        $records = $query
            ->latest('call_closed_at')
            ->paginate(15)
            ->withQueryString();

        // $records->getCollection()->transform(function (IncidentIssueRegister $item) use ($slaCalculator) {
        //     $item->sla = $slaCalculator->evaluate($item);
        //     return $item;
        // });

        return view('sla-register.index', compact('records', 'slaCalculator'));
    }

    private function formatSlaDuration($minutes): string
    {
        if ($minutes === null) {
            return '-';
        }

        $totalMinutes = (int) round($minutes);

        $days = intdiv($totalMinutes, 1440);
        $hours = intdiv($totalMinutes % 1440, 60);
        $mins = $totalMinutes % 60;

        $parts = [];

        if ($days > 0) {
            $parts[] = $days . 'd';
        }

        if ($hours > 0) {
            $parts[] = $hours . 'h';
        }

        if ($mins > 0 || empty($parts)) {
            $parts[] = $mins . 'm';
        }

        return implode(' ', $parts);
    }   

}
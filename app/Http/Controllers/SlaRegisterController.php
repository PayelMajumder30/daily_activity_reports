<?php

namespace App\Http\Controllers;

use App\Models\{IncidentIssueRegister, IncidentSlaRegister};
use App\Services\SlaCalculatorService;
use App\Exports\SlaRegisterExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SlaRegisterController extends Controller
{
    public function index(Request $request, SlaCalculatorService $slaCalculator)
    {
        $query = IncidentIssueRegister::query()->with(['supportUser:id,name', 'category:id,title'])->where('status', 'Close');
            
        if ($request->filled('priority')) {
            $query->where('priority_status', $request->input('priority'));
        }

        // Closing From Date
        if ($request->filled('from_date')) {
            $query->whereDate('call_closed_at', '>=', $request->from_date);
        }

        // Closing To Date
        if ($request->filled('to_date')) {
            $query->whereDate('call_closed_at', '<=', $request->to_date);
        }

        if ($request->filled('search')) {
            $search = trim($request->input('search'));

            $query->where(function ($q) use ($search) {
                $q->where ('call_id', 'like', "%{$search}%")
                    ->orWhereHas('supportUser', fn ($u) => $u->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('category', fn ($c) => $c->where('title', 'like', "%{$search}%"));
            });
        }

        // Response Time SLA Miss Filter
        if($request->filled('response_sla_miss')) {
            $query->whereExists(function ($q) use ($request) {
                $q->select(DB::raw(1))
                    ->from('incident_sla_registers')
                    ->whereColumn('incident_sla_registers.incident_issue_register_id', 'incident_issue_registers.id')
                    ->where('incident_sla_registers.response_sla_miss', $request->response_sla_miss === 'yes' ? 1 : 0);
            });
        }

        // Resolution Time SLA Miss Filter
        if ($request->filled('resolution_sla_miss')) {
            $query->whereExists(function ($q) use ($request) {
                $q->select(DB::raw(1))
                    ->from('incident_sla_registers')
                    ->whereColumn('incident_sla_registers.incident_issue_register_id', 'incident_issue_registers.id')
                    ->where('incident_sla_registers.resolution_sla_miss', $request->resolution_sla_miss === 'yes' ? 1 : 0);
            });
        }

        $records = $query->latest('call_closed_at')->paginate(15)->withQueryString();

        return view('sla-register.index', compact('records', 'slaCalculator'));
    }

    private function formatSlaDuration($minutes): string
    {
        if ($minutes === null) {
            return '-';
        }

        $totalMinutes = (int) round($minutes);

        $days   = intdiv($totalMinutes, 1440);
        $hours  = intdiv($totalMinutes % 1440, 60);
        $mins   = $totalMinutes % 60;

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
    
    public function export(Request $request) {
        return Excel::download(
            new SlaRegisterExport($request->only([
                'search', 'priority', 'from_date', 'to_date', 'response_sla_miss', 'resolution_sla_miss'
            ])),
            'SLA_Register_' . now()->format('d-m-Y') . '.xlsx'
        );
    }



}
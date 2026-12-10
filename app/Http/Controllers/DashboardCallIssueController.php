<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\{IncidentIssueRegister, TaskRegister, User};

class DashboardCallIssueController extends Controller
{
    //   

    public function index(Request $request)
    {
        $selectedEngineer = $request->input('engineer_id');
        $selectedStatus   = $request->input('status');
        $fromDate         = $request->input('from_date');
        $toDate           = $request->input('to_date');

        // 1. Dropdown list of engineers (role == 2, or adjust if needed)
        $filterEngineers = User::query()->where('role', 2)->orderBy('name')->get(['id', 'name']);     

        // 2. Merge Incident + Task registers (including call_generated_at for date filter)
        $incidents = IncidentIssueRegister::query()->select('status', 'support_user_id', 'call_generated_at');
            
        $tasks = TaskRegister::query()->select('status', 'support_user_id', 'call_generated_at');
            
        $merged = DB::query()
                            ->fromSub($incidents->unionAll($tasks), 'combined_registers')
                            ->when($selectedEngineer, fn ($q) => $q->where('support_user_id', $selectedEngineer))
                            ->when($selectedStatus, fn ($q) => $q->where('status', $selectedStatus))
                            ->when($fromDate, fn ($q) => $q->whereDate('call_generated_at', '>=', $fromDate))
                            ->when($toDate, fn ($q) => $q->whereDate('call_generated_at', '<=', $toDate));

        // 3. Pie Chart Data
        $statuses = $selectedStatus ? [$selectedStatus] : ['Open', 'Attend', 'Close'];
        $rawStatusCounts = (clone $merged)->select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->pluck('total', 'status');
                
        $statusCounts = collect($statuses)->map(fn ($st) => (int) ($rawStatusCounts[$st] ?? 0))->values();     

        // 4. Bar Chart Data (Engineer-wise)
        $rawEngineerCounts = (clone $merged)->whereNotNull('support_user_id')->select('support_user_id', 'status', DB::raw('COUNT(*) as total'))
                                ->groupBy('support_user_id', 'status')->get();
            
        $chartEngineers = User::query()->whereIn('id', $rawEngineerCounts->pluck('support_user_id')->unique())->orderBy('name')->get(['id', 'name']);
            
        $engineerIds      = $chartEngineers->pluck('id')->values();
        $engineerLabels   = $chartEngineers->pluck('name')->values();
        $openByEngineer   = [];
        $attendByEngineer = [];
        $closeByEngineer  = [];

        foreach ($chartEngineers as $eng) {
            $rows = $rawEngineerCounts->where('support_user_id', $eng->id)->pluck('total', 'status');
            $openByEngineer[]   = (int) ($rows['Open'] ?? 0);
            $attendByEngineer[] = (int) ($rows['Attend'] ?? 0);
            $closeByEngineer[]  = (int) ($rows['Close'] ?? 0);
        }

        return view('dashboard.index', compact('filterEngineers', 'selectedEngineer', 'selectedStatus', 'fromDate', 'toDate', 'statuses',
                                                'statusCounts', 'engineerIds', 'engineerLabels', 'openByEngineer', 'attendByEngineer', 'closeByEngineer')); 
    }



    public function details(Request $request)
    {
        $validated = $request->validate([
            'status'      => ['required', 'in:Open,Attend,Close'],
            'engineer_id' => ['nullable', 'integer', 'exists:users,id'],
            'from_date'   => ['nullable', 'date'],
            'to_date'     => ['nullable', 'date'],
        ]);

        $status     = $validated['status'];
        $engineerId = $validated['engineer_id'] ?? null;
        $fromDate   = $validated['from_date'] ?? null;
        $toDate     = $validated['to_date'] ?? null;

        $applyFilters = function ($query) use ($status, $engineerId, $fromDate, $toDate) {
            return $query
                ->where('status', $status)
                ->when($engineerId, fn ($q) => $q->where('support_user_id', $engineerId))
                ->when($fromDate, fn ($q) => $q->whereDate('call_generated_at', '>=', $fromDate))
                ->when($toDate, fn ($q) => $q->whereDate('call_generated_at', '<=', $toDate));
        };

        $incidentQuery = $applyFilters(IncidentIssueRegister::query()->with('supportUser:id,name'))->select([                                                                
                                            'id', 'call_id', 'support_user_id', 'engineer_remarks',
                                            'status', 'call_generated_at', 'call_attended_at', 'call_closed_at',]);
                                        

        $taskQuery = $applyFilters(TaskRegister::query()->with('supportUser:id,name'))->select([
                                        'id', 'call_id', 'support_user_id', 'engineer_remarks',
                                        'status', 'call_generated_at', 'call_attended_at', 'call_closed_at', ]);
                                   

        $formatRow = fn ($row, $source) => [
            'source'            => $source,
            'call_id'           => $row->call_id ?? '-',
            'engineer_name'     => optional($row->supportUser)->name ?? '-',
            'engineer_remarks'  => $row->engineer_remarks ?? '-',
            'status'            => $row->status ?? '-',
            'call_generated_at' => optional($row->call_generated_at)->format('d M Y h:i A') ?? '-',
            'call_attended_at'  => optional($row->call_attended_at)->format('d M Y h:i A') ?? '-',
            'call_closed_at'    => optional($row->call_closed_at)->format('d M Y h:i A') ?? '-',
            'sort_ts'           => optional($row->call_generated_at)->timestamp ?? 0,
        ];

        $rows = $incidentQuery->get()->map(fn ($r) => $formatRow($r, 'Incident'))
                                ->concat($taskQuery->get()->map(fn ($r) => $formatRow($r, 'Task')))
                                ->sortByDesc('sort_ts')->values()                             
                                ->map(function ($item) {
                                    unset($item['sort_ts']);
                                    return $item;
                                });

        return response()->json([
            'status' => true,
            'count'  => $rows->count(),
            'data'   => $rows,
        ]);
    }


}

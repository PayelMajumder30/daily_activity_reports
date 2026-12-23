<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\SlaCalculatorService;
use Carbon\Carbon;
use App\Models\{IncidentIssueRegister, TaskRegister, User};

class DashboardCallIssueController extends Controller
{
    //   

    // public function index(Request $request, SlaCalculatorService $slaCalculator)
    // {
    //     $selectedEngineer = $request->input('engineer_id');
    //     $selectedStatus   = $request->input('status');
    //     $fromDate         = $request->input('from_date');
    //     $toDate           = $request->input('to_date');

    //     // 1. Dropdown list of engineers (role == 2, or adjust if needed)
    //     $filterEngineers = User::query()->where('role', 2)->orderBy('name')->get(['id', 'name']);     

    //     // 2. Merge Incident + Task registers (including call_generated_at for date filter)
    //     $incidents = IncidentIssueRegister::query()->select('status', 'support_user_id', 'call_generated_at');
            
    //     $tasks = TaskRegister::query()->select('status', 'support_user_id', 'call_generated_at');
            
    //     $merged = DB::query()
    //                         ->fromSub($incidents->unionAll($tasks), 'combined_registers')
    //                         ->when($selectedEngineer, fn ($q) => $q->where('support_user_id', $selectedEngineer))
    //                         ->when($selectedStatus, fn ($q) => $q->where('status', $selectedStatus))
    //                         ->when($fromDate, fn ($q) => $q->whereDate('call_generated_at', '>=', $fromDate))
    //                         ->when($toDate, fn ($q) => $q->whereDate('call_generated_at', '<=', $toDate));

    //     // 3. Pie Chart Data
    //     $statuses = $selectedStatus ? [$selectedStatus] : ['Open', 'Attend', 'Close'];
    //     $rawStatusCounts = (clone $merged)->select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->pluck('total', 'status');
                
    //     $statusCounts = collect($statuses)->map(fn ($st) => (int) ($rawStatusCounts[$st] ?? 0))->values();     

    //     // 4. Bar Chart Data (Engineer-wise)
    //     $rawEngineerCounts = (clone $merged)->whereNotNull('support_user_id')->select('support_user_id', 'status', DB::raw('COUNT(*) as total'))
    //                             ->groupBy('support_user_id', 'status')->get();
            
    //     $chartEngineers = User::query()->whereIn('id', $rawEngineerCounts->pluck('support_user_id')->unique())->orderBy('name')->get(['id', 'name']);
            
    //     $engineerIds      = $chartEngineers->pluck('id')->values();
    //     $engineerLabels   = $chartEngineers->pluck('name')->values();
    //     $openByEngineer   = [];
    //     $attendByEngineer = [];
    //     $closeByEngineer  = [];

    //     foreach ($chartEngineers as $eng) {
    //                 $rows = $rawEngineerCounts->where('support_user_id', $eng->id)->pluck('total', 'status');
    //                 $openByEngineer[]   = (int) ($rows['Open'] ?? 0);
    //                 $attendByEngineer[] = (int) ($rows['Attend'] ?? 0);
    //                 $closeByEngineer[]  = (int) ($rows['Close'] ?? 0);
    //             }
    //     // --------------------------------------------------
    //     // 5. Engineer-wise Total Working Hours
    //     //    Incident + Task Registers
    //     // --------------------------------------------------

    //     $timeIncidents = IncidentIssueRegister::query()
    //         ->select([
    //             'support_user_id',
    //             'status',
    //             'priority_status',
    //             'call_generated_at',
    //             'call_attended_at',
    //             'call_closed_at',
    //         ]);

    //     $timeTasks = TaskRegister::query()
    //         ->select([
    //             'support_user_id',
    //             'status',
    //             'priority_status',
    //             'call_generated_at',
    //             'call_attended_at',
    //             'call_closed_at',
    //         ]);

    //     $timeRecords = DB::query()
    //         ->fromSub(
    //             $timeIncidents->unionAll($timeTasks),
    //             'combined_time_registers'
    //         )
    //         ->whereNotNull('support_user_id')
    //         ->whereNotNull('call_attended_at')
    //         ->whereIn('status', ['Attend', 'Close'])

    //         // Apply the same dashboard filters.
    //         ->when($selectedEngineer, function ($query) use ($selectedEngineer) {
    //             $query->where('support_user_id', $selectedEngineer);
    //         })
    //         ->when($selectedStatus, function ($query) use ($selectedStatus) {
    //             $query->where('status', $selectedStatus);
    //         })
    //         ->when($fromDate, function ($query) use ($fromDate) {
    //             $query->whereDate('call_generated_at', '>=', $fromDate);
    //         })
    //         ->when($toDate, function ($query) use ($toDate) {
    //             $query->whereDate('call_generated_at', '<=', $toDate);
    //         })
    //         ->get([
    //             'support_user_id',
    //             'status',
    //             'priority_status',
    //             'call_attended_at',
    //             'call_closed_at',
    //         ]);

    //     // Calculate current time only once.
    //     $now = Carbon::now();

    //     // Selected To Date is inclusive.
    //     // Example: 10 Dec means calculation ends at 11 Dec 00:00.
    //     $calculationEnd = $toDate ? Carbon::parse($toDate)->addDay()->startOfDay() : $now->copy();

    //     // Never calculate beyond the actual current time.
    //     if ($calculationEnd->gt($now)) {
    //         $calculationEnd = $now->copy();
    //     }

    //     // Accumulate working seconds engineer-wise.
    //     $workingSecondsByEngineer = [];

    //     // foreach ($timeRecords as $record) {

    //     //     $start = Carbon::parse($record->call_attended_at);

    //     //     // Attended but not closed.
    //     //     if ($record->status === 'Attend') {

    //     //         // Unclosed call: stop at selected To Date.
    //     //         $end = $calculationEnd->copy();

    //     //     } else {

    //     //         // Closed call.
    //     //         if (!$record->call_closed_at) {
    //     //             continue;
    //     //         }

    //     //         $end = Carbon::parse($record->call_closed_at);
    //     //     }

    //     //     $workingSeconds = $slaCalculator->calculateWorkingSeconds(
    //     //         $start,
    //     //         $end,
    //     //         $record->priority_status
    //     //     );

    //     //     $engineerId = $record->support_user_id;

    //     //     if (!isset($workingSecondsByEngineer[$engineerId])) {
    //     //         $workingSecondsByEngineer[$engineerId] = 0;
    //     //     }

    //     //     $workingSecondsByEngineer[$engineerId] += $workingSeconds;
    //     // }


    //     foreach ($timeRecords as $record) {

    //         // Original attended time.
    //         $start = Carbon::parse($record->call_attended_at);

    //         // Selected date range boundaries.
    //         $calculationStart = $fromDate
    //             ? Carbon::parse($fromDate)->startOfDay()
    //             : null;

    //         // Selected To Date is inclusive.
    //         $calculationEnd = $toDate
    //             ? Carbon::parse($toDate)->addDay()->startOfDay()
    //             : $now->copy();

    //         // Never calculate beyond current time.
    //         if ($calculationEnd->gt($now)) {
    //             $calculationEnd = $now->copy();
    //         }

    //         // Restrict start to selected From Date.
    //         if ($calculationStart && $start->lt($calculationStart)) {
    //             $start = $calculationStart->copy();
    //         }

    //         // Determine end time.
    //         if ($record->status === 'Attend') {

    //             // Unclosed call: calculate up to selected To Date.
    //             $end = $calculationEnd->copy();

    //         } else {

    //             // Closed call.
    //             if (!$record->call_closed_at) {
    //                 continue;
    //             }

    //             $end = Carbon::parse($record->call_closed_at);

    //             // Do not calculate beyond selected To Date.
    //             if ($end->gt($calculationEnd)) {
    //                 $end = $calculationEnd->copy();
    //             }
    //         }

    //         // Ignore invalid or zero-duration intervals.
    //         if ($start->gte($end)) {
    //             continue;
    //         }

    //         $workingSeconds = $slaCalculator->calculateWorkingSeconds(
    //             $start,
    //             $end,
    //             $record->priority_status
    //         );

    //         $engineerId = $record->support_user_id;

    //         if (!isset($workingSecondsByEngineer[$engineerId])) {
    //             $workingSecondsByEngineer[$engineerId] = 0;
    //         }

    //         $workingSecondsByEngineer[$engineerId] += $workingSeconds;
    //     }


    //     // Convert seconds into decimal hours.
    //     // Keep the same engineer ordering as the existing bar chart.
    //     // $totalHoursByEngineer = [];

    //     // foreach ($chartEngineers as $eng) {

    //     //     $totalSeconds = $workingSecondsByEngineer[$eng->id] ?? 0;
    //     //     $totalHoursByEngineer[] = round($totalSeconds / 3600, 2);
                
    //     // }

    //     $totalHoursByEngineer = [];
    //     $totalWorkingTimeFormatted = [];

    //     foreach ($chartEngineers as $eng) {

    //         $totalSeconds = $workingSecondsByEngineer[$eng->id] ?? 0;

    //         // Numeric value for Chart.js
    //         $totalHoursByEngineer[] = round($totalSeconds / 3600, 2);

    //         // Formatted value for display
    //         $hours = intdiv($totalSeconds, 3600);
    //         $minutes = intdiv($totalSeconds % 3600, 60);

    //         $totalWorkingTimeFormatted[] = "{$hours} hrs {$minutes} mins";
    //     }


    //     return view('dashboard.index', compact(
    //         'filterEngineers',
    //         'selectedEngineer',
    //         'selectedStatus',
    //         'fromDate',
    //         'toDate',
    //         'statuses',
    //         'statusCounts',
    //         'engineerIds',
    //         'engineerLabels',
    //         'openByEngineer',
    //         'attendByEngineer',
    //         'closeByEngineer',
    //         'totalHoursByEngineer'
    //     ));
    // }

    public function index(Request $request, SlaCalculatorService $slaCalculator)
    {
        $selectedEngineer = $request->input('engineer_id');
        $selectedStatus   = $request->input('status');
        $fromDate         = $request->input('from_date');
        $toDate           = $request->input('to_date');

        // 1. Dropdown list of engineers (role == 2, or adjust if needed)
        $filterEngineers = User::query()->where('role', 2)->orderBy('name')->get(['id', 'name']);

        // 2. Merge Incident + Task registers (filter by call_attended_at)
        $incidents = IncidentIssueRegister::query()->select('status', 'support_user_id', 'call_attended_at');

        $tasks = TaskRegister::query()->select('status', 'support_user_id', 'call_attended_at');

        $merged = DB::query()
            ->fromSub($incidents->unionAll($tasks), 'combined_registers')
            ->when($selectedEngineer, fn ($q) => $q->where('support_user_id', $selectedEngineer))
            ->when($selectedStatus, fn ($q) => $q->where('status', $selectedStatus))
            ->when($fromDate, fn ($q) => $q->whereDate('call_attended_at', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('call_attended_at', '<=', $toDate));

        // 3. Pie Chart Data
        $statuses = $selectedStatus ? [$selectedStatus] : ['Open', 'Attend', 'Close'];
        $rawStatusCounts = (clone $merged)->select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->pluck('total', 'status');

        $statusCounts = collect($statuses)->map(fn ($st) => (int) ($rawStatusCounts[$st] ?? 0))->values();

        // 4. Bar Chart Data (Engineer-wise)
        $rawEngineerCounts = (clone $merged)
            ->whereNotNull('support_user_id')
            ->select('support_user_id', 'status', DB::raw('COUNT(*) as total'))
            ->groupBy('support_user_id', 'status')
            ->get();

        $chartEngineers = User::query()
            ->whereIn('id', $rawEngineerCounts->pluck('support_user_id')->unique())
            ->orderBy('name')
            ->get(['id', 'name']);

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

        // --------------------------------------------------
        // 5. Engineer-wise Total Working Hours
        //    Incident + Task Registers
        // --------------------------------------------------
        $timeIncidents = IncidentIssueRegister::query()
            ->select([
                'support_user_id',
                'status',
                'priority_status',
                'call_attended_at',
                'call_closed_at',
            ]);

        $timeTasks = TaskRegister::query()
            ->select([
                'support_user_id',
                'status',
                'priority_status',
                'call_attended_at',
                'call_closed_at',
            ]);

        $timeRecords = DB::query()
            ->fromSub(
                $timeIncidents->unionAll($timeTasks),
                'combined_time_registers'
            )
            ->whereNotNull('support_user_id')
            ->whereNotNull('call_attended_at')
            ->whereIn('status', ['Attend', 'Close'])

            // Apply the same dashboard filters (by call_attended_at).
            ->when($selectedEngineer, function ($query) use ($selectedEngineer) {
                $query->where('support_user_id', $selectedEngineer);
            })
            ->when($selectedStatus, function ($query) use ($selectedStatus) {
                $query->where('status', $selectedStatus);
            })
            ->when($fromDate, function ($query) use ($fromDate) {
                $query->whereDate('call_attended_at', '>=', $fromDate);
            })
            ->when($toDate, function ($query) use ($toDate) {
                $query->whereDate('call_attended_at', '<=', $toDate);
            })
            ->get([
                'support_user_id',
                'status',
                'priority_status',
                'call_attended_at',
                'call_closed_at',
            ]);

        // Calculate current time only once.
        $now = Carbon::now();

        // Selected date range boundaries.
        $calculationStart = $fromDate
            ? Carbon::parse($fromDate)->startOfDay()
            : null;

        // Selected To Date is inclusive.
        // Example: 10 Dec means calculation ends at 11 Dec 00:00.
        $calculationEnd = $toDate
            ? Carbon::parse($toDate)->addDay()->startOfDay()
            : $now->copy();

        // Never calculate beyond the actual current time.
        if ($calculationEnd->gt($now)) {
            $calculationEnd = $now->copy();
        }

        // Accumulate working seconds engineer-wise.
        $workingSecondsByEngineer = [];

        foreach ($timeRecords as $record) {
            // Original attended time.
            $start = Carbon::parse($record->call_attended_at);

            // Restrict start to selected From Date.
            if ($calculationStart && $start->lt($calculationStart)) {
                $start = $calculationStart->copy();
            }

            // Determine end time.
            if ($record->status === 'Attend') {
                // Unclosed call: calculate up to selected To Date.
                $end = $calculationEnd->copy();
            } else {
                // Closed call.
                if (!$record->call_closed_at) {
                    continue;
                }

                $end = Carbon::parse($record->call_closed_at);

                // Do not calculate beyond selected To Date.
                if ($end->gt($calculationEnd)) {
                    $end = $calculationEnd->copy();
                }
            }

            // Ignore invalid or zero-duration intervals.
            if ($start->gte($end)) {
                continue;
            }

            $workingSeconds = $slaCalculator->calculateWorkingSeconds(
                $start,
                $end,
                $record->priority_status
            );

            $engineerId = $record->support_user_id;

            if (!isset($workingSecondsByEngineer[$engineerId])) {
                $workingSecondsByEngineer[$engineerId] = 0;
            }

            $workingSecondsByEngineer[$engineerId] += $workingSeconds;
        }

        $totalHoursByEngineer = [];
        $totalWorkingTimeFormatted = [];

        foreach ($chartEngineers as $eng) {
            $totalSeconds = $workingSecondsByEngineer[$eng->id] ?? 0;

            // Numeric value for Chart.js
            $totalHoursByEngineer[] = round($totalSeconds / 3600, 2);

            // Formatted value for display
            $hours = intdiv($totalSeconds, 3600);
            $minutes = intdiv($totalSeconds % 3600, 60);

            $totalWorkingTimeFormatted[] = "{$hours} hrs {$minutes} mins";
        }

        return view('dashboard.index', compact(
            'filterEngineers',
            'selectedEngineer',
            'selectedStatus',
            'fromDate',
            'toDate',
            'statuses',
            'statusCounts',
            'engineerIds',
            'engineerLabels',
            'openByEngineer',
            'attendByEngineer',
            'closeByEngineer',
            'totalHoursByEngineer',
            'totalWorkingTimeFormatted'
        ));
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
                ->when($fromDate, fn ($q) => $q->whereDate('call_attended_at', '>=', $fromDate))
                ->when($toDate, fn ($q) => $q->whereDate('call_attended_at', '<=', $toDate));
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

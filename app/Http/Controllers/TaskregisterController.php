<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Exports\TaskRegisterExport;
use App\Models\{TaskRegister, IssueCategory, User};
use Maatwebsite\Excel\Facades\Excel;

class TaskRegisterController extends Controller
{
    /**
     * Task Register Index
     */
    public function index()
    {
        $openTasks = $this->taskQuery()
                            ->where('status', 'Open')
                            ->latest()
                            ->paginate(10, ['*'], 'open_page');

        $attendTasks = $this->taskQuery()
                            ->where('status', 'Attend')
                            ->latest()
                            ->paginate(10, ['*'], 'attend_page');

        $closeTasks = $this->taskQuery()
                            ->where('status', 'Close')
                            ->latest()
                            ->paginate(10, ['*'], 'close_page');

        $engineers = $this->engineerQuery()->orderBy('name')->get();

        return view('task-register.index', compact('openTasks', 'attendTasks', 'closeTasks', 'engineers'));
    }

    /**
     * Common Task Query
     */
    private function taskQuery()
    {
        $query = TaskRegister::with([
            'supportUser',
            'category'
        ]);

        // Engineer: Only assigned tasks
        if (auth()->user()->role == 2) {
            $query->where('support_user_id', auth()->id());
        }

        // Call Coordinator: Only tasks assigned to
        // engineers from permitted stations
        if (auth()->user()->role == 1) {
            $stationIds = permittedStationIds();

            $query->whereHas('supportUser', function ($q) use ($stationIds) {
                $q->whereIn('station_id', $stationIds);
            });
        }

        return $query;
    }

    /**
     * Common Active Engineer Query
     */
    private function engineerQuery()
    {
        $query = User::where('role', 2)
            ->where('status', 1);

        if (auth()->user()->role == 1) {
            $stationIds = permittedStationIds();

            $query->whereIn('station_id', $stationIds);
        }

        return $query;
    }

    /**
     * Create Task Page
     */
    public function create()
    {
        if (auth()->user()->role == 2) {
            abort(403);
        }

        $engineers = $this->engineerQuery()
            ->orderBy('name')
            ->get();

        $categories = IssueCategory::where('status', 1)
            ->orderBy('title')
            ->get();

        return view('task-register.create', compact(
            'engineers',
            'categories'
        ));
    }

    /**
     * Store New Task
     */
    public function store(Request $request)
    {
        if (auth()->user()->role == 2) {
            abort(403);
        }

        $validated = $request->validate([
            'support_user_id' => 'required|exists:users,id',
            'category_id' => 'required|exists:issue_categories,id',
            'remarks' => 'required|string',
            'priority_status' => 'required|in:Critical,High,Medium,Low',
        ]);

        // Validate selected engineer
        $engineer = $this->engineerQuery()
            ->where('id', $validated['support_user_id'])
            ->first();

        if (!$engineer) {
            return back()
                ->withErrors([
                    'support_user_id' => 'Invalid engineer selected or engineer is outside your permitted station.'
                ])
                ->withInput();
        }

        // Generate task and call ID
        $task = DB::transaction(function () use ($validated) {

            $task = TaskRegister::create([
                'call_id' => 'TEMP',
                'support_user_id' => $validated['support_user_id'],
                'category_id' => $validated['category_id'],
                'remarks' => $validated['remarks'],
                'priority_status' => $validated['priority_status'],
                'status' => 'Open',
                'call_generated_at' => now(),
            ]);

            $task->update([
                'call_id' => 'TSK-' .
                    $task->call_generated_at->format('Ymd') . '-' .
                    str_pad($task->id, 4, '0', STR_PAD_LEFT),
            ]);

            return $task;
        });

        eventLog(
            'Task Generated',
            'Task Register',
            'Task ' . $task->call_id .
            ' assigned to ' . $engineer->name .
            '. Priority: ' . $task->priority_status
        );

        return redirect()
            ->route('task-register.index')
            ->with('success', 'Task generated successfully.');
    }

    /**
     * Get Task Details
     */

    public function details($id)
    {
        $task = $this->taskQuery()->find($id);

        if (!$task) {
            return response()->json([
                'status' => false,
                'message' => 'Task not found.'
            ], 404);
        }

        return response()->json([
            'status' => true,

            'data' => [
                'id' => $task->id,
                'call_id' => $task->call_id,
                'status' => $task->status,

                'engineer' => $task->supportUser?->name ?? 'N/A',
                'category' => $task->category?->title ?? 'N/A',

                'priority_status' => $task->priority_status ?? 'Medium',

                'remarks' => $task->remarks,
                'engineer_remarks' => $task->engineer_remarks,

                'call_generated_at' => $task->call_generated_at?->format('d-m-Y H:i:s'),
                'call_attended_at' => $task->call_attended_at?->format('d-m-Y H:i:s'),
                'call_closed_at' => $task->call_closed_at?->format('d-m-Y H:i:s'),
            ]
        ]);
    }

    /**
     * Attend Task
     */
    public function attend(Request $request, $id)
    {
        $task = TaskRegister::findOrFail($id);

        if (auth()->user()->role != 2 ||
            $task->support_user_id != auth()->id()) {
            abort(403, 'Unauthorized');
        }

        if ($task->status != 'Open') {
            return response()->json([
                'message' => 'Only Open tasks can be attended.'
            ], 422);
        }

        $request->validate([
            'remarks' => 'required|string|max:2000',
        ]);

        $task->update([
            'engineer_remarks'  => $request->remarks,
            'status'            => 'Attend',
            'call_attended_at'  => now(),
        ]);

        // Event Log
        eventLog(
            'Task Attended',
            'Task Register',
            'Task ' . $task->call_id .
            ' attended by ' . auth()->user()->name
        );

        return response()->json([
            'status' => true,
            'message' => 'Task attended successfully.'
        ]);
    }

    /**
     * Close Task
     */
    public function close(Request $request, $id)
    {
        $task = TaskRegister::findOrFail($id);

        if (auth()->user()->role != 2 ||
            $task->support_user_id != auth()->id()) {
            abort(403, 'Unauthorized');
        }

        if ($task->status != 'Attend') {
            return response()->json([
                'message' => 'Only attended tasks can be closed.'
            ], 422);
        }

        $request->validate([
            'remarks' => 'required|string|max:2000',
        ]);

        $task->update([
            'engineer_remarks' => $request->remarks,
            'status' => 'Close',
            'call_closed_at' => now(),
        ]);

        // Event Log
        eventLog(
            'Task Closed',
            'Task Register',
            'Task ' . $task->call_id .
            ' closed by ' . auth()->user()->name
        );

        return response()->json([
            'status' => true,
            'message' => 'Task closed successfully.'
        ]);
    }

    /**
     * Reassign Engineer
     */
    public function changeEngineer(Request $request, $id)
    {
        if (!in_array(auth()->user()->role, [0, 1])) {
            abort(403);
        }

        $request->validate([
            'support_user_id' => 'required|exists:users,id',
        ]);

        $task = $this->taskQuery()->findOrFail($id);

        // Engineer can only be changed while Open
        if ($task->status !== 'Open') {
            return response()->json([
                'status' => false,
                'message' => 'Engineer cannot be changed after the task has been attended.'
            ], 422);
        }

        // Validate engineer and coordinator station permission
        $engineer = $this->engineerQuery()
            ->where('id', $request->support_user_id)
            ->first();

        if (!$engineer) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid engineer selected or engineer is outside your permitted station.'
            ], 422);
        }

        if ((int) $task->support_user_id === (int) $engineer->id) {
            return response()->json([
                'status' => false,
                'message' => 'Please select a different engineer.'
            ], 422);
        }

        $oldEngineer = $task->supportUser;

        $task->update([
            'support_user_id' => $engineer->id,
        ]);

        eventLog(
            'Engineer Reassigned',
            'Task Register',
            'Task ' . $task->call_id .
            ' reassigned from ' . ($oldEngineer?->name ?? 'Unknown') .
            ' to ' . $engineer->name
        );

        return response()->json([
            'status' => true,
            'message' => 'Assigned engineer changed successfully.',
            'engineer' => $engineer->name,
        ]);
    }

    /**
     * Update Engineer Remarks
     */
    public function updateRemarks(Request $request, $id)
    {
        $task = $this->taskQuery()->findOrFail($id);

        if ($task->status !== 'Attend') {
            return response()->json([
                'status' => false,
                'message' => 'Remarks can only be updated for attended tasks.'
            ], 422);
        }

        if ($task->support_user_id != auth()->id() ||
            auth()->user()->role != 2) {

            return response()->json([
                'status' => false,
                'message' => 'You are not authorized to update this task.'
            ], 403);
        }

        $validated = $request->validate([
            'engineer_remarks' => 'required|string',
        ]);

        $task->update([
            'engineer_remarks' => $validated['engineer_remarks']
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Engineer remarks updated successfully.'
        ]);
    }

      /**
     * export tasks
     */
    public function export(string $status)
    {
        // Restrict to allowed roles if needed (matching your blade check)
        if (!in_array(auth()->user()->role, [0, 1])) {
            abort(403, 'Unauthorized action.');
        }

        // Normalize/validate status ('Open', 'Attend', 'Close')
        $allowedStatuses = ['Open', 'Attend', 'Close'];
        if (!in_array($status, $allowedStatuses, true)) {
            abort(404, 'Invalid task status.');
        }

        $fileName = 'task-register-' . strtolower($status) . '-' . now()->format('Y-m-d_H-i-s') . '.xlsx';

        return Excel::download(new TaskRegisterExport($status), $fileName);
    }
}

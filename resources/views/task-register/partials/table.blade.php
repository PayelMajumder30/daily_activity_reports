
<div class="table-responsive">

    <table class="table table-bordered table-hover align-middle">

        <thead>
            <tr>
                <th>Sl No</th>
                <th>Call ID</th>
                <th>Assigned To</th>
                <th>Category</th>
                <th>Call Priority</th>
                <th>Call Generation Time</th>
                <th>Call Attend Time</th>
                <th>Call Closing Time</th>
                <th>Task Details</th>
                <th>Remarks of Service Engineer</th>
                <th>Status</th>
              
            </tr>
        </thead>

        <tbody>

            @forelse($tasks as $task)

                @php
                    $priority = $task->priority_status ?? 'Medium';

                    $priorityClass = match ($priority) {
                        'Critical' => 'bg-danger',
                        'High' => 'bg-warning text-dark',
                        'Medium' => 'bg-primary',
                        'Low' => 'bg-success',
                        default => 'bg-secondary',
                    };
                @endphp

                <tr>

                    <td>{{ $tasks->firstItem() + $loop->index }}</td>

                    <td>
                        <strong>{{ $task->call_id }}</strong>
                    </td>

                    <td>
                        @if($task->status === 'Open' &&
                            in_array(auth()->user()->role, [0, 1]))

                            <button type="button"
                                class="btn btn-link p-0 assigned-engineer-btn"
                                data-id="{{ $task->id }}"
                                data-engineer-id="{{ $task->support_user_id }}"
                                data-engineer-name="{{ $task->supportUser?->name ?? 'N/A' }}">

                                {{ $task->supportUser?->name ?? 'N/A' }}

                            </button>

                        @else

                            {{ $task->supportUser?->name ?? 'N/A' }}

                        @endif
                    </td>

                    <td>{{ $task->category?->title ?? 'N/A' }}</td>

                    <td>
                        <span class="badge {{ $priorityClass }} px-3 py-2">
                            {{ $priority }}
                        </span>
                    </td>

                    <td>
                        {{ $task->call_generated_at?->format('d-m-Y H:i:s') ?? '-' }}
                    </td>

                    <td>
                        {{ $task->call_attended_at?->format('d-m-Y H:i:s') ?? '-' }}
                    </td>

                    <td>
                        {{ $task->call_closed_at?->format('d-m-Y H:i:s') ?? '-' }}
                    </td>

                    <td>
                        {{ \Illuminate\Support\Str::limit(strip_tags($task->remarks), 50) }}
                    </td>

                    <td>
                        {{ \Illuminate\Support\Str::limit(strip_tags($task->engineer_remarks ?? ''), 50) ?: 'N/A' }}
                    </td>

                   <td>
                        @if(auth()->user()->role == 2 && $task->support_user_id == auth()->id())

                            @if($task->status == 'Open')

                                <button type="button"
                                    class="btn btn-sm btn-danger task-status-btn"
                                    data-id="{{ $task->id }}"
                                    data-status="Attend">
                                    Attend
                                </button>

                            @elseif($task->status == 'Attend')

                                <button type="button"
                                    class="btn btn-sm btn-warning task-status-btn"
                                    data-id="{{ $task->id }}"
                                    data-status="Close">
                                    Close
                                </button>

                            @else

                                <span class="badge bg-success">Closed</span>

                            @endif

                        @else

                            @if($task->status == 'Open')
                                <span class="badge bg-danger">Open</span>
                            @elseif($task->status == 'Attend')
                                <span class="badge bg-warning text-dark">Attended</span>
                            @else
                                <span class="badge bg-success">Closed</span>
                            @endif

                        @endif
                    </td>

                </tr>

            @empty

                <tr>
                    <td colspan="11" class="text-center text-muted">
                        No Task Found
                    </td>
                </tr>

            @endforelse

        </tbody>

    </table>

    <div class="d-flex justify-content-end mt-3">
        {{ $tasks->links() }}
    </div>

</div>

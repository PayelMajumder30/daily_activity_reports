<div class="table-responsive">

    <table class="table table-bordered table-hover align-middle">

        <thead>

            <tr>
                <th>Sl No</th>
                <th>Call ID</th>
                <th>Custodian Name</th>
                <th>Asset Model</th>
                <th>Tag No</th>
                <th>Serial No</th>
                <th>Assigned To</th>
                <th>Call Priority</th>
                <th>Call Generation Time</th>
                <th>Call Attend Time</th>
                <th>Call Closing Time</th>
                <th>Complaint received from User</th>
                <th>Remarks of Service Engineer</th>
                <th>Status</th>
            </tr>

        </thead>

        <tbody>

            @forelse($incidents as $incident)

                @php
                    $asset = $incident->assetIssueRegister?->assetInventory;
                    $custodian = $incident->assetIssueRegister?->custodian;
                @endphp

                <tr>

                    <td>{{ $incidents->firstItem() + $loop->index  }}</td>
                                           
                    <td>
                        <strong>{{ $incident->call_id }}</strong>                                                
                    </td>
                    
                    <td>{{ $custodian->custodian_name ?? 'N/A' }}</td>                                                                      
                    <td>
                        {{ $asset?->assetModel?->model_name ?? $asset?->assetModel?->title ?? 'N/A' }}                                                
                    </td>

                    <td>{{ $asset?->tag_no ?? 'N/A' }} </td>                                           
                    <td>{{ $asset?->serial_no ?? 'N/A' }}</td>                                         
                    <!-- <td>{{ $incident->supportUser?->name ?? 'N/A' }}</td>                                           -->
                    <td>
                        @if($incident->status === 'Open' && in_array(auth()->user()->role, [0, 1]))
                            <button class="btn btn-link p-0 assigned-engineer-btn" data-id="{{ $incident->id }}" data-engineer-id="{{ $incident->support_user_id }}"
                                data-engineer-name="{{ $incident->supportUser?->name ?? 'N/A' }}" title="Reassign Engineer">
                                {{ $incident->supportUser?->name ?? 'N/A' }}
                            </button>
                        @else
                            {{ $incident->supportUser?->name ?? 'N/A' }}
                        @endif
                    </td>
                    
                    <td>
                        @php
                            $priority = $incident->priority_status ?? 'Medium';

                            $priorityClass = match ($priority) {
                                'Critical' => 'bg-danger',
                                'High'     => 'bg-warning text-dark',
                                'Medium'   => 'bg-primary',
                                'Low'      => 'bg-success',
                                default    => 'bg-secondary',
                            };
                        @endphp

                        <span class="badge {{ $priorityClass }} px-3 py-2">
                            {{ $priority }}
                        </span>
                    </td>

                    <td>{{ $incident->call_generated_at?->format('d-m-Y H:i:s') ?? '-' }}</td>                                           
                    <td>{{ $incident->call_attended_at?->format('d-m-Y H:i:s') ?? '-' }}</td>                                           
                    <td>{{ $incident->call_closed_at?->format('d-m-Y H:i:s') ?? '-' }}</td>                                           
                    <td>{{ \Illuminate\Support\Str::limit(strip_tags($incident->remarks), 50) }}</td>    
                    {{-- Engineer Remarks --}}
                    <td>
                        {{ \Illuminate\Support\Str::limit(strip_tags($incident->engineer_remarks ?? ''), 50) ?: 'N/A' }}
                    </td>                                       
                    <td>
                        @if($incident->status == 'Open')
                            <button type="button" class="btn btn-sm btn-danger incident-status-btn" data-id="{{ $incident->id }}" data-status="Open">                                                                                                         
                                Attend
                            </button>

                            @elseif($incident->status == 'Attend')

                                <div class="d-inline-flex align-items-center gap-2 flex-wrap">

                                    <button type="button" class="btn btn-sm btn-warning incident-status-btn"
                                        data-id="{{ $incident->id }}" data-status="Attend">
                                        Close
                                    </button>

                                    @if(auth()->user()->role == 2)
                                        <button type="button" class="btn btn-sm btn-info update-engineer-remarks-btn"
                                            data-id="{{ $incident->id }}" data-remarks="{{ $incident->engineer_remarks ?? '' }}">                                         
                                            <i class="fas fa-edit"></i> Update Remarks
                                        </button>
                                    @endif

                                </div>

                        @else

                            <button type="button" class="btn btn-sm btn-success incident-status-btn" data-id="{{ $incident->id }}" data-status="Close">
                                Closed
                            </button>

                        @endif
                    </td>

                </tr>

            @empty

                <tr>

                    <td colspan="11" class="text-center text-muted">                       
                        No Incident Found
                    </td>

                </tr>

            @endforelse

        </tbody>

    </table>

    <div class="d-flex justify-content-end mt-3">
        {{ $incidents->links() }}
    </div>

</div>
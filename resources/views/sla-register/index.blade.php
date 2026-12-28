@extends('layouts.app')

@section('title', 'SLA Register')

@section('content')
<div class="container-fluid py-4">
    <div class="row mb-4 align-items-center">
        <div class="col-md-8">
            <h2 class="fw-bold mb-1">
                <i class="bi bi-speedometer2 me-2"></i>
                Service Level Agreement Register
            </h2>
            <p class="text-muted mb-0">
                Response and resolution SLA tracking for closed incident calls (excluding weekends & active holidays)
            </p>
        </div>
        <div class="col-md-4 text-md-end">
            <span class="text-secondary fw-semibold">{{ now()->format('d M Y') }}</span>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('sla-register.index') }}" class="row g-3 align-items-end">
                <div class="col-md-2">
                    <label for="search" class="form-label fw-semibold">Search (Call ID / Engineer / Category)</label>
                    <input type="text" id="search" name="search" class="form-control"
                           value="{{ request('search') }}" placeholder="Enter Call ID, Engineer, or Category">
                </div>

                {{-- Call priority --}}
                <div class="col-md-2">
                    <label for="priority" class="form-label fw-semibold">Call Priority</label>
                    <select id="priority" name="priority" class="form-select">
                        <option value="">All Priorities</option>
                        @foreach(['Critical', 'High', 'Medium', 'Low'] as $prio)
                            <option value="{{ $prio }}" {{ request('priority') === $prio ? 'selected' : '' }}>
                                {{ $prio }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- From Date --}}
                <div class="col-md-2">
                    <label for="from_date" class="form-label fw-semibold">Closing From Date</label>
                    <input type="date" id="from_date" name="from_date" class="form-control" value="{{ request('from_date') }}">
                </div>

                {{-- To Date --}}
                <div class="col-md-2">
                    <label for="to_date" class="form-label fw-semibold">Closing To Date</label>
                    <input type="date" id="to_date" name="to_date" class="form-control" value="{{ request('to_date') }}">
                </div>

                <div class="col-md-2">
                    <label for="response_sla_miss" class="form-label fw-semibold">
                        Response Time SLA Miss
                    </label>
                    <select name="response_sla_miss" id="response_sla_miss" class="form-select">
                        <option value="">All</option>
                        <option value="yes" {{ request('response_sla_miss') === 'yes' ? 'selected' : '' }}>
                            Yes
                        </option>
                        <option value="no" {{ request('response_sla_miss') === 'no' ? 'selected' : '' }}>
                            No
                        </option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label for="resolution_sla_miss" class="form-label fw-semibold">
                        Resolution Time SLA Miss
                    </label>
                    <select name="resolution_sla_miss" id="resolution_sla_miss" class="form-select">
                        <option value="">All</option>
                        <option value="yes" {{ request('resolution_sla_miss') === 'yes' ? 'selected' : '' }}>
                            Yes
                        </option>
                        <option value="no" {{ request('resolution_sla_miss') === 'no' ? 'selected' : '' }}>
                            No
                        </option>
                    </select>
                </div>

                <div class="col-md-4 d-flex flex-wrap align-items-center gap-2">
                    <button type="submit" class="btn btn-primary text-nowrap">
                        <i class="bi bi-search me-1"></i> Search
                    </button>
                    <a href="{{ route('sla-register.index') }}" class="btn btn-secondary text-nowrap">
                        Reset
                    </a>
                    
                    <a href="{{ route('sla-register.export', request()->query()) }}" class="btn btn-sm btn-success text-nowrap">                
                        <i class="bi bi-file-earmark-excel me-1"></i>
                        Export to Excel
                    </a>
                  
                </div>
               
            </form>
        </div>
    </div>

    {{-- SLA Register Table --}}
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Call ID</th>
                            <th>Assigned To</th>
                            <th>Category</th>
                            <th>Call Priority</th>
                            <th>Call Generation Time</th>
                            <th>Call Attend Time</th>
                            <th>Call Closing Time</th>
                            <th>Remarks of Service Engineer</th>
                            <th>Response Time</th>
                            <th>Resolution Time</th>
                            <th>Response Time SLA Miss</th>
                            <th>Resolution Time SLA Miss</th>
                            <th>Penalty Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $row)
                            <tr>
                                <td><strong>{{ $row->call_id }}</strong></td>
                                <td>{{ optional($row->supportUser)->name ?? '-' }}</td>
                                <td>{{ optional($row->category)->title ?? '-' }}</td>
                                <td>
                                    @php
                                        $prioBadge = match($row->priority_status) {
                                            'Critical' => 'bg-danger',
                                            'High'     => 'bg-warning text-dark',
                                            'Medium'   => 'bg-info text-dark',
                                            default    => 'bg-secondary',
                                        };
                                    @endphp
                                    <span class="badge {{ $prioBadge }}">{{ $row->priority_status }}</span>
                                </td>
                                <td>{{ optional($row->call_generated_at)->format('d-m-Y h:i A') ?? '-' }}</td>
                                <td>{{ optional($row->call_attended_at)->format('d-m-Y h:i A') ?? '-' }}</td>
                                <td>{{ optional($row->call_closed_at)->format('d-m-Y h:i A') ?? '-' }}</td>
                                <td>{{ $row->engineer_remarks ?? '-' }}</td>
                                <td class="{{ optional($row->slaRegister)->response_sla_miss ? 'table-danger fw-bold text-danger' : '' }}">
                                    {{ $slaCalculator->formatMinutes($row->slaRegister?->response_time_minutes) }}</td>
                                <td class="{{ optional($row->slaRegister)->resolution_sla_miss ? 'table-danger fw-bold text-danger' : '' }}">
                                    {{ $slaCalculator->formatMinutes($row->slaRegister?->resolution_time_minutes) }}</td>
                                <td>
                                    @if(optional($row->slaRegister)->response_sla_miss)
                                        <span class="badge bg-danger">Yes</span>
                                    @else
                                        <span class="badge bg-success">No</span>
                                    @endif
                                </td>
                                <td>
                                    @if(optional($row->slaRegister)->resolution_sla_miss)
                                        <span class="badge bg-danger">Yes</span>
                                    @else
                                        <span class="badge bg-success">No</span>
                                    @endif
                                </td>
                                <td class="fw-bold">
                                    ₹{{ number_format($row->slaRegister?->penalty_amount ?? 0, 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="13" class="text-center text-muted py-4">
                                    No closed incident calls found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $records->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
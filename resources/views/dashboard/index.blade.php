@extends('layouts.app')

@section('title', 'Dashboard')
@section('content')

<div class="container-fluid py-4">

<div class="row mb-4">
        <div class="col-md-8">
            <h2 class="fw-bold">
                <i class="bi bi-bar-chart-line"></i>
                Dashboard
            </h2>
            <p class="text-muted">
                Combined overview of Incident Issue Register and Task Register
            </p>
        </div>

        <div class="col-md-4 text-end">
            <h6 class="text-secondary">
                {{ now()->format('d M Y') }}
            </h6>
        </div>
    </div>

    {{-- Search Filter Card --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-funnel me-2"></i>Search Filter</h5>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('call-issue.dashboard') }}" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label for="filter_engineer_id" class="form-label fw-semibold">Engineer Name</label>
                    <select name="engineer_id" id="filter_engineer_id" class="form-select">
                        <option value="">All Engineers</option>
                        @foreach($filterEngineers as $eng)
                            <option value="{{ $eng->id }}" {{ (string) $selectedEngineer === (string) $eng->id ? 'selected' : '' }}>
                                {{ $eng->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <label for="filter_status" class="form-label fw-semibold">Status</label>
                    <select name="status" id="filter_status" class="form-select">
                        <option value="">All Status</option>
                        <option value="Open" {{ $selectedStatus === 'Open' ? 'selected' : '' }}>Open</option>
                        <option value="Attend" {{ $selectedStatus === 'Attend' ? 'selected' : '' }}>Attend</option>
                        <option value="Close" {{ $selectedStatus === 'Close' ? 'selected' : '' }}>Close</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label for="filter_from_date" class="form-label fw-semibold">From Date</label>
                    <input type="date" name="from_date" id="filter_from_date" class="form-control" placeholder="dd/mm/yyyy" value="{{ $fromDate }}">
                </div>

                <div class="col-md-2">
                    <label for="filter_to_date" class="form-label fw-semibold">To Date</label>
                    <input type="date" name="to_date" id="filter_to_date" class="form-control" placeholder="dd/mm/yyyy" value="{{ $toDate }}">
                </div>

                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search me-1"></i> Search
                    </button>
                    <a href="{{ route('call-issue.dashboard') }}" class="btn btn-secondary w-100">
                        Reset
                    </a>
                </div>
            </form>
        </div>
    </div>
    

    {{-- Charts Row --}}
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card shadow-sm h-100">
                <div class="card-header">
                    <h5 class="mb-0">Status Distribution (Click slice to view)</h5>
                </div>
                <div class="card-body d-flex align-items-center justify-content-center">
                    <canvas id="statusPieChart" style="max-height: 340px; cursor: pointer;"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm h-100">
                <div class="card-header">
                    <h5 class="mb-0">Engineer-wise Status (Click bar segment to view)</h5>
                </div>
                <div class="card-body">
                    <canvas id="engineerBarChart" style="max-height: 340px; cursor: pointer;"></canvas>
                </div>
            </div>
        </div>

        {{-- Engineer-wise Total Working Hours --}}
        <div class="col-lg-4">
            <div class="card shadow-sm h-100">
                <div class="card-header">
                    <h5 class="mb-0">
                        Engineer-wise Total Working Hours
                    </h5>
                </div>

                <div class="card-body">
                    <div style="position: relative; height: 380px;">
                        <canvas id="engineerWorkingHoursChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>


    {{-- Shared Drill-Down Details Card --}}
    <div class="card shadow-sm mt-4 d-none" id="callDetailsCard">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-0" id="callDetailsTitle">Call Details</h5>
                <small class="text-muted" id="callDetailsSubtitle"></small>
            </div>
            <button type="button" class="btn-close" id="closeDetailsCardBtn" aria-label="Close"></button>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover align-middle mb-0" id="callDetailsTable">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Type</th>
                            <th>Call ID</th>
                            <th>Engineer Name</th>
                            <th>Engineer Remarks</th>
                            <th>Status</th>
                            <th>Call Generated At</th>
                            <th>Call Attended</th>
                            <th>Call Closed</th>
                        </tr>
                    </thead>
                    <tbody id="callDetailsTbody"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@push('scripts')

<script>
    $(function () {
        const detailsUrl        = "{{ route('call-issue.details') }}";
        const activeEngineerId  = @json($selectedEngineer);
        const activeFromDate    = @json($fromDate);
        const activeToDate      = @json($toDate);

        const statusLabels = @json($statuses);
        const statusData   = @json($statusCounts);

        const engIds       = @json($engineerIds);
        const engLabels    = @json($engineerLabels);
        const openData     = @json($openByEngineer);
        const attendData   = @json($attendByEngineer);
        const closeData    = @json($closeByEngineer);
        const workingHoursData = @json($totalHoursByEngineer);

        const statusColorMap = {
            'Open': '#ff6384',
            'Attend': '#ffcd56',
            'Close': '#4bc0c0'
        };

        function escapeHtml(text) {
            return $('<div>').text(text ?? '-').html();
        }

        function renderStatusBadge(status) {
            if (status === 'Open')   return '<span class="badge bg-danger">Open</span>';
            if (status === 'Attend') return '<span class="badge bg-warning text-dark">Attend</span>';
            if (status === 'Close')  return '<span class="badge bg-success">Close</span>';
            return '<span class="badge bg-secondary">' + escapeHtml(status) + '</span>';
        }

        function loadCallDetails(params, headingText, subText) {
            const queryParams = Object.assign({}, params, {
                from_date: activeFromDate || '',
                to_date: activeToDate || ''
            });

            $('#callDetailsCard').removeClass('d-none');
            $('#callDetailsTitle').text(headingText);
            $('#callDetailsSubtitle').text(subText);
            $('#callDetailsTbody').html(
                '<tr><td colspan="9" class="text-center py-3 text-muted">Loading calls...</td></tr>'
            );

            $.ajax({
                url: detailsUrl,
                type: 'GET',
                data: queryParams,
                success: function (res) {
                    const rows = res.data || [];
                    $('#callDetailsSubtitle').text(subText + ' • Total: ' + rows.length);

                    if (!res.status || rows.length === 0) {
                        $('#callDetailsTbody').html(
                            '<tr><td colspan="9" class="text-center py-3 text-muted">No records found.</td></tr>'
                        );
                        return;
                    }

                    let html = '';
                    rows.forEach(function (item, idx) {
                        html += '<tr>' +
                            '<td>' + (idx + 1) + '</td>' +
                            '<td><span class="badge bg-light text-dark border">' + escapeHtml(item.source) + '</span></td>' +
                            '<td><strong>' + escapeHtml(item.call_id) + '</strong></td>' +
                            '<td>' + escapeHtml(item.engineer_name) + '</td>' +
                            '<td>' + escapeHtml(item.engineer_remarks) + '</td>' +
                            '<td>' + renderStatusBadge(item.status) + '</td>' +
                            '<td>' + escapeHtml(item.call_generated_at) + '</td>' +
                            '<td>' + escapeHtml(item.call_attended_at) + '</td>' +
                            '<td>' + escapeHtml(item.call_closed_at) + '</td>' +
                        '</tr>';
                    });

                    $('#callDetailsTbody').html(html);
                },
                error: function (xhr) {
                    const msg = xhr.responseJSON?.message || 'Error loading call details.';
                    $('#callDetailsTbody').html(
                        '<tr><td colspan="9" class="text-center py-3 text-danger">' + escapeHtml(msg) + '</td></tr>'
                    );
                }
            });
        }

        $('#closeDetailsCardBtn').on('click', function () {
            $('#callDetailsCard').addClass('d-none');
        });

        // Pie Chart
        new Chart(document.getElementById('statusPieChart'), {
            type: 'pie',
            data: {
                labels: statusLabels,
                datasets: [{
                    data: statusData,
                    backgroundColor: statusLabels.map(st => statusColorMap[st] || '#6c757d')
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } },
                onClick: function (event, elements) {
                    if (!elements.length) return;
                    const selectedStatus = statusLabels[elements[0].index];

                    loadCallDetails(
                        {
                            status: selectedStatus,
                            engineer_id: activeEngineerId || ''
                        },
                        selectedStatus + ' Calls' + (activeEngineerId ? ' (Filtered Engineer)' : ' (All Engineers)'),
                        'Merged Incident Issue Register + Task Register • Status: ' + selectedStatus
                    );
                }
            }
        });

        // Stacked Bar Chart
        new Chart(document.getElementById('engineerBarChart'), {
            type: 'bar',
            data: {
                labels: engLabels,
                datasets: [
                    { label: 'Open',   data: openData,   backgroundColor: '#ff6384' },
                    { label: 'Attend', data: attendData, backgroundColor: '#ffcd56' },
                    { label: 'Close',  data: closeData,  backgroundColor: '#4bc0c0' }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: { stacked: true },
                    y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } }
                },
                plugins: { legend: { position: 'bottom' } },
                onClick: function (event, elements, chart) {
                    if (!elements.length) return;
                    const el           = elements[0];
                    const engineerId   = engIds[el.index];
                    const engineerName = engLabels[el.index];
                    const statusName   = chart.data.datasets[el.datasetIndex].label;

                    loadCallDetails(
                        { status: statusName, engineer_id: engineerId },
                        engineerName + ' — ' + statusName + ' Calls',
                        'Merged Incident Issue Register + Task Register • Engineer: ' + engineerName + ' • Status: ' + statusName
                    );
                }
            }
        });


        // Engineer-wise Total Working Hours Chart

        const workingHoursLabelPlugin = {
            id: 'workingHoursLabels',

            afterDatasetsDraw(chart) {
                const ctx = chart.ctx;
                const dataset = chart.data.datasets[0];

                chart.getDatasetMeta(0).data.forEach((bar, index) => {

                    const value = Number(dataset.data[index]);

                    ctx.save();

                    ctx.font = 'bold 12px Arial';
                    ctx.fillStyle = '#343a40';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'bottom';

                    ctx.fillText(
                        value.toLocaleString(undefined, {
                            maximumFractionDigits: 2
                        }) + ' hrs',
                        bar.x,
                        bar.y - 6
                    );

                    ctx.restore();
                });
            }
        };

        new Chart(
            document.getElementById('engineerWorkingHoursChart'),
            {
                type: 'bar',

                data: {
                    labels: engLabels,

                    datasets: [{
                        label: 'Total Working Hours',
                        data: workingHoursData,

                        backgroundColor: '#FFAE42',
                        borderColor: '#FBD5AB',
                        borderWidth: 1,

                        borderRadius: 5,
                        maxBarThickness: 65
                    }]
                },

                plugins: [workingHoursLabelPlugin],

                options: {
                    responsive: true,
                    maintainAspectRatio: false,

                    layout: {
                        padding: {
                            top: 25
                        }
                    },

                    plugins: {
                        legend: {
                            display: false
                        },

                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return 'Total Working Hours: ' +
                                        Number(context.raw).toFixed(2) + ' hrs';
                                }
                            }
                        }
                    },

                    scales: {
                        x: {
                            title: {
                                display: true,
                                text: 'Engineer Name',
                                font: {
                                    weight: 'bold'
                                }
                            }
                        },

                        y: {
                            beginAtZero: true,

                            title: {
                                display: true,
                                text: 'Total Working Hours',
                                font: {
                                    weight: 'bold'
                                }
                            },

                            ticks: {
                                precision: 0,

                                callback: function(value) {
                                    return value + ' hrs';
                                }
                            }
                        }
                    }
                }
            }
        );

    });
</script>
@endpush
@endsection
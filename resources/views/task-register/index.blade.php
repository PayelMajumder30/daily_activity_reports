@extends('layouts.app')

@section('title', 'Task Register')

@section('content')
<meta name="csrf-token" content="{{ csrf_token() }}">
<div class="container-fluid py-4">

    {{-- Page Header --}}
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="fw-bold">
                <i class="bi bi-exclamation-triangle me-2"></i>
                Task register
            </h2>

            <p class="text-muted">
                Manage Task registers
            </p>
        </div>

        <div class="col-md-4 text-end">
            <h6 class="text-secondary">
                {{ now()->format('d M Y') }}
            </h6>
        </div>
    </div>

    <div class="card">

        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                Task Register
            </h5>

            @if(in_array(auth()->user()->role, [0, 1]))
                <a href="{{ route('task-register.create') }}"
                   class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i>
                    Generate New Task
                </a>
            @endif
        </div>

        <div class="card-body">
            {{-- Task Tabs --}}
            <ul class="nav nav-tabs" id="taskTabs" role="tablist">

                <li class="nav-item">
                    <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#openTasks" type="button">
                        Open
                        <span class="badge bg-danger">{{ $openTasks->total() }}</span>
                    </button>
                </li>

                <li class="nav-item">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#attendTasks" type="button">
                        Attended
                        <span class="badge bg-warning text-dark">{{ $attendTasks->total() }}</span>
                    </button>
                </li>

                <li class="nav-item">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#closeTasks" type="button">
                        Closed
                        <span class="badge bg-success">{{ $closeTasks->total() }}</span>
                    </button>
                </li>

            </ul>

            <div class="tab-content mt-3">

                {{-- OPEN --}}
                <div class="tab-pane fade show active" id="openTasks">
                    @if(in_array(auth()->user()->role, [0, 1]))
                        <div class="d-flex justify-content-end mb-3">
                            <a href="{{ route('task-register.export', 'Open') }}" class="btn btn-success btn-sm">                              
                                <i class="fas fa-file-excel"></i>
                                Export Open Tasks
                            </a>
                        </div>
                    @endif

                    @include('task-register.partials.table', [
                        'tasks' => $openTasks
                    ])
                </div>

                {{-- ATTEND --}}
                <div class="tab-pane fade" id="attendTasks">
                    @if(in_array(auth()->user()->role, [0, 1]))
                        <div class="d-flex justify-content-end mb-3">
                            <a href="{{ route('task-register.export', 'Attend') }}"
                               class="btn btn-success btn-sm">
                                <i class="fas fa-file-excel"></i>
                                Export Attended Tasks
                            </a>
                        </div>
                    @endif

                    @include('task-register.partials.table', [
                        'tasks' => $attendTasks
                    ])
                </div>

                {{-- CLOSE --}}
                <div class="tab-pane fade" id="closeTasks">
                    @if(in_array(auth()->user()->role, [0, 1]))
                        <div class="d-flex justify-content-end mb-3">
                            <a href="{{ route('task-register.export', 'Close') }}" class="btn btn-success btn-sm">                              
                                <i class="fas fa-file-excel"></i>
                                Export Closed Tasks
                            </a>
                        </div>
                    @endif

                    @include('task-register.partials.table', [
                        'tasks' => $closeTasks
                    ])
                </div>

            </div>
        </div>

        {{-- Task Details / Attend / Close Modal --}}
        <div class="modal fade" id="taskModal" tabindex="-1">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">

                    <div class="modal-header">
                        <h5 class="modal-title" id="taskModalTitle">
                            Task Details
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">

                        <input type="hidden" id="task_id">

                        <div class="row">

                            <div class="col-md-6 mb-3">
                                <strong>Call ID:</strong>
                                <div id="modal_task_call_id">-</div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <strong>Status:</strong>
                                <div id="modal_task_status">-</div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <strong>Assigned Engineer:</strong>
                                <div id="modal_task_engineer">-</div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <strong>Category:</strong>
                                <div id="modal_task_category">-</div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <strong>Priority:</strong>
                                <div id="modal_task_priority">-</div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <strong>Call Generated:</strong>
                                <div id="modal_task_generated">-</div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <strong>Call Attended:</strong>
                                <div id="modal_task_attended">-</div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <strong>Call Closed:</strong>
                                <div id="modal_task_closed">-</div>
                            </div>

                        </div>

                        <hr>

                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                Task Details
                                <span class="badge bg-secondary ms-2">Read Only</span>
                            </label>

                            <textarea id="modal_task_remarks" class="form-control bg-light" rows="4" readonly style="resize:none;"></textarea>        
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                Remarks of Service Engineer
                                <span class="badge bg-primary ms-2" id="taskRemarksBadge">
                                    Editable
                                </span>
                            </label>

                            <textarea id="modal_task_engineer_remarks" class="form-control" rows="4" readonly placeholder="Enter engineer remarks..."></textarea>

                            <small class="text-primary" id="taskRemarksHelp">
                                Service Engineer can update these remarks during Attend and Close.
                            </small>
                        </div>

                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            Cancel
                        </button>

                        @if(auth()->user()->role == 2)
                            <button type="button" class="btn btn-primary" id="taskActionBtn">
                                Save
                            </button>
                        @endif
                    </div>

                </div>
            </div>
        </div>

    </div>

    {{-- Update Engineer Remarks Modal --}}
    <div class="modal fade" id="updateTaskRemarksModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title">
                        Update Engineer Remarks
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" id="update_remarks_task_id">

                    <div class="mb-3">
                        <label class="form-label fw-bold">
                            Remarks of Service Engineer
                        </label>

                        <textarea id="update_task_engineer_remarks" class="form-control" rows="5" placeholder="Enter engineer remarks..."></textarea>
                        <small class="text-muted">
                            Updating remarks will not close this task.
                        </small>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="button" class="btn btn-primary" id="saveTaskEngineerRemarks">
                        <i class="fas fa-save"></i>
                        Update Remarks
                    </button>
                </div>

            </div>
        </div>
    </div>

    {{-- Change Assigned Engineer Modal --}}
    <div class="modal fade" id="changeEngineerModal" tabindex="-1">
        <div class="modal-dialog modal-md modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title">
                        Change Assigned Engineer
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" id="change_engineer_task_id">

                    <div class="mb-3">
                        <label class="form-label">
                            Current Engineer
                        </label>
                        <input type="text" class="form-control" id="current_task_engineer_name" readonly>      
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            Select New Engineer
                            <span class="text-danger">*</span>
                        </label>

                        <select class="form-select" id="new_task_engineer_id">
                            <option value="">Select Engineer</option>

                            @foreach($engineers as $engineer)
                                <option value="{{ $engineer->id }}">
                                    {{ $engineer->name }}
                                    @if(!empty($engineer->emp_id))
                                        - {{ $engineer->emp_id }}
                                    @endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="button" class="btn btn-primary" id="changeTaskEngineerBtn">
                        Save
                    </button>
                </div>

            </div>
        </div>
    </div>

</div>

@push('scripts')

<script>
    $(function () {

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        const detailsUrl = "{{ route('task-register.details', ':id') }}";
        const attendUrl = "{{ route('task-register.attend', ':id') }}";
        const closeUrl = "{{ route('task-register.close', ':id') }}";
        const engineerUrl = "{{ route('task-register.changeEngineer', ':id') }}";
        const remarksUrl = "{{ route('task-register.updateRemarks', ':id') }}";

        /*
        |--------------------------------------------------------------------------
        | Auto Refresh Task Register (Every 60s)
        |--------------------------------------------------------------------------
        | Pause auto-refresh while any task modal is open.
        |--------------------------------------------------------------------------
        */
        function hasOpenTaskModal() {
            return (
                $('#taskModal').hasClass('show') ||
                $('#updateTaskRemarksModal').hasClass('show') ||
                $('#changeEngineerModal').hasClass('show')
            );
        }

        function startTaskAutoRefresh() {
            clearInterval(taskRefreshTimer);
            taskRefreshTimer = setInterval(function () {
                if (hasOpenTaskModal()) {
                    return;
                }
                location.reload();
            }, 60000);
        }

        let taskRefreshTimer = null;
        startTaskAutoRefresh();

        $('#taskModal, #updateTaskRemarksModal, #changeEngineerModal').on('shown.bs.modal', function () {
            clearInterval(taskRefreshTimer);
        });

        $('#taskModal, #updateTaskRemarksModal, #changeEngineerModal').on('hidden.bs.modal', function () {
            if (!hasOpenTaskModal()) {
                startTaskAutoRefresh();
            }
        });

        /*
        |--------------------------------------------------------------------------
        | Retain Active Tab Across Reloads
        |--------------------------------------------------------------------------
        */
        let activeTab = localStorage.getItem('activeTaskTab');
        if (activeTab) {
            let tabButton = document.querySelector('#taskTabs button[data-bs-target="' + activeTab + '"]');
            if (tabButton) {
                new bootstrap.Tab(tabButton).show();
            }
        }

        $('#taskTabs button[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
            let target = $(e.target).attr('data-bs-target');
            localStorage.setItem('activeTaskTab', target);
        });

        /*
        |--------------------------------------------------------------------------
        | Open Task Details Modal - All Roles
        |--------------------------------------------------------------------------
        */
        $(document).on('click', '.task-status-btn', function () {

            let id = $(this).data('id');
            $('#task_id').val(id);

            $.ajax({
                url: detailsUrl.replace(':id', id),
                type: 'GET',
                success: function (response) {

                    if (!response.status || !response.data) {
                        Swal.fire('Error', response.message || 'Unable to load task details.', 'error');
                        return;
                    }

                    let data = response.data;

                    $('#modal_task_call_id').text(data.call_id ?? '-');
                    $('#modal_task_status').text(data.status ?? '-');
                    $('#modal_task_engineer').text(data.engineer ?? '-');
                    $('#modal_task_category').text(data.category ?? '-');
                    $('#modal_task_priority').text(data.priority_status ?? '-');

                    $('#modal_task_generated').text(data.call_generated_at ?? '-');
                    $('#modal_task_attended').text(data.call_attended_at ?? '-');
                    $('#modal_task_closed').text(data.call_closed_at ?? '-');

                    $('#modal_task_remarks').val(data.remarks ?? '');
                    $('#modal_task_engineer_remarks').val(data.engineer_remarks ?? '');

                    let status = data.status;

                    @if(auth()->user()->role == 2)

                        if (status === 'Open') {

                            $('#taskModalTitle').text('Attend Task');
                            $('#taskActionBtn').text('Attend Task').removeClass('btn-success').addClass('btn-primary').show();
                            $('#modal_task_engineer_remarks').prop('readonly', false);
                            $('#taskRemarksBadge').text('Editable').removeClass('bg-secondary').addClass('bg-primary');                              
                            $('#taskRemarksHelp').text(
                                'You can enter your remarks before attending this task.'
                            );

                        } else if (status === 'Attend') {

                            $('#taskModalTitle').text('Close Task');
                            $('#taskActionBtn').text('Close Task').removeClass('btn-primary').addClass('btn-success').show();                             
                            $('#modal_task_engineer_remarks').prop('readonly', false);
                            $('#taskRemarksBadge').text('Editable').removeClass('bg-secondary').addClass('bg-primary');
                            $('#taskRemarksHelp').text(
                                'You can update your remarks before closing this task.'
                            );

                        } else {

                            $('#taskModalTitle').text('Task Details');
                            $('#taskActionBtn').hide();
                            $('#modal_task_engineer_remarks').prop('readonly', true);
                            $('#taskRemarksBadge').text('Read Only').removeClass('bg-primary').addClass('bg-secondary');
                            $('#taskRemarksHelp').text(
                                'This task is closed. Engineer remarks cannot be modified.'
                            );

                        }

                    @else

                        $('#taskModalTitle').text('Task Details');
                        $('#taskActionBtn').hide();
                        $('#modal_task_remarks').prop('readonly', true);
                        $('#modal_task_engineer_remarks').prop('readonly', true);
                        $('#taskRemarksBadge').text('Read Only').removeClass('bg-primary').addClass('bg-secondary');
                        $('#taskRemarksHelp').text(
                            'Only the assigned Service Engineer can modify these remarks.'
                        );

                    @endif

                    let modal = bootstrap.Modal.getOrCreateInstance(
                        document.getElementById('taskModal')
                    );

                    modal.show();
                },
                error: function (xhr) {
                    Swal.fire(
                        'Error',
                        xhr.responseJSON?.message || 'Unable to fetch task details.',
                        'error'
                    );
                }
            });

        });

        /*
        |--------------------------------------------------------------------------
        | Attend / Close Task - Engineer Only
        |--------------------------------------------------------------------------
        */
        @if(auth()->user()->role == 2)

        $('#taskActionBtn').on('click', function () {

            let id = $('#task_id').val();
            let status = $('#modal_task_status').text().trim();
            let remarks = $('#modal_task_engineer_remarks').val().trim();

            if (!remarks) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Remarks Required',
                    text: 'Please enter Engineer Remarks.',
                    confirmButtonText: 'OK'
                });
                return;
            }

            let actionUrl = '';

            if (status === 'Open') {
                actionUrl = attendUrl.replace(':id', id);
            } else if (status === 'Attend') {
                actionUrl = closeUrl.replace(':id', id);
            } else {
                return;
            }

            let button = $('#taskActionBtn');

            $.ajax({
                url: actionUrl,
                type: 'POST',
                data: {
                    remarks: remarks
                },
                beforeSend: function () {
                    button.prop('disabled', true).text('Saving...');
                },
                success: function (response) {
                    let modalInstance = bootstrap.Modal.getInstance(document.getElementById('taskModal'));
                    if (modalInstance) {
                        modalInstance.hide();
                    }

                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: response.message || 'Task updated successfully.',
                        confirmButtonText: 'OK'
                    }).then(function () {
                        location.reload();
                    });
                },
                error: function (xhr) {
                    let message = 'Something went wrong.';

                    if (xhr.responseJSON?.message) {
                        message = xhr.responseJSON.message;
                    }

                    if (xhr.responseJSON?.errors?.remarks) {
                        message = xhr.responseJSON.errors.remarks[0];
                    }

                    Swal.fire('Error', message, 'error');
                },
                complete: function () {
                    button.prop('disabled', false);

                    if (status === 'Open') {
                        button.text('Attend Task');
                    } else {
                        button.text('Close Task');
                    }
                }
            });

        });

        @endif

        /*
        |--------------------------------------------------------------------------
        | Open Update Engineer Remarks Modal
        |--------------------------------------------------------------------------
        */
        $(document).on('click', '.update-engineer-remarks-btn', function () {

            let id = $(this).data('id');
            let remarks = $(this).attr('data-remarks') || '';

            $('#update_remarks_task_id').val(id);
            $('#update_task_engineer_remarks').val(remarks);

            let modal = bootstrap.Modal.getOrCreateInstance(
                document.getElementById('updateTaskRemarksModal')
            );

            modal.show();

        });

        /*
        |--------------------------------------------------------------------------
        | Save Updated Engineer Remarks
        |--------------------------------------------------------------------------
        */
        @if(auth()->user()->role == 2)

        $('#saveTaskEngineerRemarks').on('click', function () {

            let id = $('#update_remarks_task_id').val();
            let remarks = $('#update_task_engineer_remarks').val().trim();
            let button = $(this);

            if (!remarks) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Remarks Required',
                    text: 'Please enter Engineer Remarks.',
                    confirmButtonText: 'OK'
                });
                return;
            }

            $.ajax({
                url: remarksUrl.replace(':id', id),
                type: 'POST',
                data: {
                    engineer_remarks: remarks
                },
                beforeSend: function () {
                    button.prop('disabled', true).html(
                        '<i class="fas fa-spinner fa-spin"></i> Updating...'
                    );
                },
                success: function (response) {
                    if (response.status) {
                        let modalInstance = bootstrap.Modal.getInstance(document.getElementById('updateTaskRemarksModal'));
                        if (modalInstance) {
                            modalInstance.hide();
                        }

                        Swal.fire(
                            'Success',
                            response.message,
                            'success'
                        ).then(function () {
                            location.reload();
                        });
                    } else {
                        Swal.fire(
                            'Error',
                            response.message || 'Unable to update remarks.',
                            'error'
                        );
                    }
                },
                error: function (xhr) {
                    let message = 'Something went wrong.';

                    if (xhr.responseJSON?.errors?.engineer_remarks) {
                        message = xhr.responseJSON.errors.engineer_remarks[0];
                    } else if (xhr.responseJSON?.message) {
                        message = xhr.responseJSON.message;
                    }

                    Swal.fire('Error', message, 'error');
                },
                complete: function () {
                    button.prop('disabled', false).html(
                        '<i class="fas fa-save"></i> Update Remarks'
                    );
                }
            });

        });

        @endif

        /*
        |--------------------------------------------------------------------------
        | Open Change Assigned Engineer Modal
        |--------------------------------------------------------------------------
        */
        $(document).on('click', '.assigned-engineer-btn', function () {

            let id = $(this).data('id');
            let currentEngineerId = $(this).data('engineer-id');
            let currentEngineerName = $(this).data('engineer-name');

            $('#change_engineer_task_id').val(id);
            $('#current_task_engineer_name').val(currentEngineerName);

            $('#new_task_engineer_id').val('');
            $('#new_task_engineer_id option').show();
            $('#new_task_engineer_id option[value="' + currentEngineerId + '"]').hide();

            let modal = bootstrap.Modal.getOrCreateInstance(
                document.getElementById('changeEngineerModal')
            );

            modal.show();

        });

        /*
        |--------------------------------------------------------------------------
        | Save Changed Engineer
        |--------------------------------------------------------------------------
        */
        $('#changeTaskEngineerBtn').on('click', function () {

            let id = $('#change_engineer_task_id').val();
            let newEngineerId = $('#new_task_engineer_id').val();
            let button = $(this);

            if (!newEngineerId) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Engineer Required',
                    text: 'Please select an engineer.',
                    confirmButtonText: 'OK'
                });
                return;
            }

            $.ajax({
                url: engineerUrl.replace(':id', id),
                type: 'POST',
                data: {
                    support_user_id: newEngineerId
                },
                beforeSend: function () {
                    button.prop('disabled', true).text('Saving...');
                },
                success: function (response) {
                    if (response.status) {
                        let modalInstance = bootstrap.Modal.getInstance(document.getElementById('changeEngineerModal'));
                        if (modalInstance) {
                            modalInstance.hide();
                        }

                        Swal.fire(
                            'Success',
                            response.message,
                            'success'
                        ).then(function () {
                            location.reload();
                        });
                    } else {
                        Swal.fire(
                            'Error',
                            response.message || 'Unable to change engineer.',
                            'error'
                        );
                    }
                },
                error: function (xhr) {
                    let message = 'Something went wrong.';

                    if (xhr.responseJSON?.message) {
                        message = xhr.responseJSON.message;
                    }

                    if (xhr.responseJSON?.errors?.support_user_id) {
                        message = xhr.responseJSON.errors.support_user_id[0];
                    }

                    Swal.fire('Error', message, 'error');
                },
                complete: function () {
                    button.prop('disabled', false).text('Save');
                }
            });

        });

    });
</script>

@endpush
@endsection
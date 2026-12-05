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

        {{-- Task Tabs --}}
        <ul class="nav nav-tabs mb-3" role="tablist">

            <li class="nav-item">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#openTasks" type="button">

                    Open
                    <span class="badge bg-danger">{{ $openTasks->count() }}</span>
                </button>
            </li>

            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#attendTasks" type="button">
                    Attended
                    <span class="badge bg-warning text-dark">{{ $attendTasks->count() }}</span>
                </button>
            </li>

            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#closeTasks" type="button">
                    Closed
                    <span class="badge bg-success">{{ $closeTasks->count() }}</span>
                </button>
            </li>

        </ul>

        <div class="tab-content">

            <div class="tab-pane fade show active" id="openTasks">
                @include('task-register.partials.table', [
                    'tasks' => $openTasks
                ])
            </div>

            <div class="tab-pane fade" id="attendTasks">
                @include('task-register.partials.table', [
                    'tasks' => $attendTasks
                ])
            </div>

            <div class="tab-pane fade" id="closeTasks">
                @include('task-register.partials.table', [
                    'tasks' => $closeTasks
                ])
            </div>

        </div>

    </div>


    {{-- Task Details Modal --}}

    <div class="modal fade" id="taskActionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="taskActionModalTitle">
                        Task Details
                    </h5>

                    <button type="button" class="btn-close btn-close-white"
                        data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <input type="hidden" id="task_action_id">
                    <input type="hidden" id="task_action_status">

                    <div class="mb-3">
                        <label class="form-label">Call ID</label>
                        <input type="text" id="task_action_call_id"
                            class="form-control" readonly>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Task Details</label>
                        <textarea id="task_action_remarks"
                            class="form-control" rows="3" readonly></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            Remarks of Service Engineer
                        </label>

                        <textarea id="task_action_engineer_remarks"
                            class="form-control" rows="4"
                            placeholder="Enter your remarks"></textarea>

                        <small class="text-danger" id="task_action_error"></small>
                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button" class="btn btn-secondary"
                        data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="button" class="btn btn-primary"
                        id="saveTaskActionBtn">
                        Submit
                    </button>

                </div>

            </div>
        </div>
    </div>

    
    {{-- Update Engineer Remarks Modal --}}

    <div class="modal fade"
        id="updateTaskRemarksModal"
        tabindex="-1">

        <div class="modal-dialog modal-lg modal-dialog-centered">

            <div class="modal-content">

                <div class="modal-header">

                    <h5 class="modal-title">
                        Update Engineer Remarks
                    </h5>

                    <button type="button"
                        class="btn-close"
                        data-bs-dismiss="modal">
                    </button>

                </div>

                <div class="modal-body">

                    <input type="hidden" id="update_remarks_task_id">

                    <div class="mb-3">

                        <label class="form-label fw-bold">
                            Remarks of Service Engineer
                        </label>

                        <textarea id="update_task_engineer_remarks"
                            class="form-control"
                            rows="5"
                            placeholder="Enter engineer remarks...">
                        </textarea>

                        <small class="text-muted">
                            Updating remarks will not close this task.
                        </small>

                        <small class="text-danger d-block"
                            id="updateTaskRemarksError">
                        </small>

                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">

                        Cancel

                    </button>

                    <button type="button"
                        class="btn btn-primary"
                        id="saveTaskEngineerRemarks">

                        <i class="fas fa-save"></i>
                        Update Remarks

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

    const escapeHtml = function (value) {
        return $('<div>').text(value ?? '').html();
    };

  

    // =====================================
    // ATTEND / CLOSE TASK
    // =====================================

    $(document).on('click', '.task-status-btn', function () {

        let taskId = $(this).data('id');
        let status = $(this).data('status');

        $('#task_action_id').val(taskId);
        $('#task_action_status').val(status);

        $('#taskActionModalTitle').text(
            status === 'Attend' ? 'Attend Task' : 'Close Task'
        );

        $('#saveTaskActionBtn').text(
            status === 'Attend' ? 'Attend Task' : 'Close Task'
        );

        $('#task_action_error').text('');

        $.ajax({
            url: detailsUrl.replace(':id', taskId),
            type: "GET",
            success: function (response) {
                if (!response.status || !response.data) {
                    Swal.fire('Error', response.message || 'Unable to load task details.', 'error');
                    return;
                }

                $('#task_action_call_id').val(response.data.call_id ?? '');
                $('#task_action_remarks').val(response.data.remarks ?? '');
                $('#task_action_engineer_remarks').val(response.data.engineer_remarks ?? '');

                $('#taskActionModal').modal('show');
            },
            error: function (xhr) {
                Swal.fire(
                    'Error',
                    xhr.responseJSON?.message || 'Unable to load task details.',
                    'error'
                );
            }
        });

    });


    $('#saveTaskActionBtn').on('click', function () {

        let taskId = $('#task_action_id').val();
        let status = $('#task_action_status').val();
        let remarks = $('#task_action_engineer_remarks').val().trim();

        $('#task_action_error').text('');

        if (!remarks) {
            $('#task_action_error').text(
                'Please enter Engineer Remarks.'
            );
            return;
        }

        let actionText = status === 'Attend' ? 'attend' : 'close';

        Swal.fire({
            title: 'Are you sure?',
            text: 'Do you want to ' + actionText + ' this task?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, Proceed',
            cancelButtonText: 'Cancel'
        }).then((result) => {

            if (!result.isConfirmed) {
                return;
            }

            let url = status === 'Attend'
                ? attendUrl.replace(':id', taskId)
                : closeUrl.replace(':id', taskId);

            $.ajax({
                url: url,
                type: "POST",
                data: {
                    remarks: remarks,
                    _token: "{{ csrf_token() }}"
                },
                success: function (response) {
                    $('#taskActionModal').modal('hide');

                    Swal.fire(
                        'Success',
                        response.message ?? 'Task updated successfully.',
                        'success'
                    ).then(() => {
                        location.reload();
                    });
                },
                error: function (xhr) {
                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;

                        $('#task_action_error').text(
                            errors.remarks ? errors.remarks[0] :
                            'Please check the entered information.'
                        );
                    } else {
                        Swal.fire(
                            'Error',
                            xhr.responseJSON?.message ?? 'Something went wrong.',
                            'error'
                        );
                    }
                }
            });
        });

    });


    // =====================================
    // REASSIGN ENGINEER
    // =====================================

    $(document).on('click', '.assigned-engineer-btn', function () {

        let id = $(this).data('id');
        let currentEngineer = $(this).data('engineer-id');

        let engineerOptions = `
            <option value="">Select Engineer</option>

            @foreach($engineers as $engineer)
                <option value="{{ $engineer->id }}"
                    {{ '' }}>
                    {{ addslashes($engineer->name) }}
                </option>
            @endforeach
        `;

        Swal.fire({

            title: 'Reassign Engineer',

            html: `
                <select id="swalEngineer" class="form-select">
                    ${engineerOptions}
                </select>
            `,

            showCancelButton: true,

            confirmButtonText: 'Reassign',

            didOpen: () => {
                $('#swalEngineer').val(currentEngineer);
            },

            preConfirm: () => {

                let engineerId = $('#swalEngineer').val();

                if (!engineerId) {
                    Swal.showValidationMessage('Please select an engineer.');
                    return false;
                }

                if (engineerId == currentEngineer) {
                    Swal.showValidationMessage('Please select a different engineer.');
                    return false;
                }

                return engineerId;
            }

        }).then((result) => {

            if (!result.isConfirmed) return;

            $.ajax({

                url: engineerUrl.replace(':id', id),

                type: 'POST',

                data: {
                    support_user_id: result.value
                },

                success: function (response) {

                    if (response.status) {

                        Swal.fire(
                            'Success',
                            response.message,
                            'success'
                        ).then(() => {
                            location.reload();
                        });

                    } else {

                        Swal.fire('Error', response.message, 'error');

                    }

                },

                error: function (xhr) {

                    Swal.fire(
                        'Error',
                        xhr.responseJSON?.message || 'Unable to reassign engineer.',
                        'error'
                    );

                }

            });

        });

    });


    // =====================================
    // UPDATE ENGINEER REMARKS
    // =====================================

    $(document).on('click', '.update-engineer-remarks-btn', function () {

        let id = $(this).data('id');
        let remarks = $(this).attr('data-remarks') || '';

        Swal.fire({

            title: 'Update Engineer Remarks',

            input: 'textarea',

            inputValue: remarks,

            inputPlaceholder: 'Enter engineer remarks...',

            showCancelButton: true,

            confirmButtonText: 'Update',

            inputValidator: (value) => {

                if (!value || !value.trim()) {
                    return 'Please enter engineer remarks.';
                }

            }

        }).then((result) => {

            if (!result.isConfirmed) return;

            $.ajax({

                url: remarksUrl.replace(':id', id),

                type: 'POST',

                data: {
                    engineer_remarks: result.value
                },

                success: function (response) {

                    if (response.status) {

                        Swal.fire(
                            'Success',
                            response.message,
                            'success'
                        ).then(() => {
                            location.reload();
                        });

                    } else {

                        Swal.fire(
                            'Error',
                            response.message,
                            'error'
                        );

                    }

                },

                error: function (xhr) {

                    Swal.fire(
                        'Error',
                        xhr.responseJSON?.message || 'Unable to update remarks.',
                        'error'
                    );

                }

            });

        });

    });

});
</script>


@endpush
@endsection
@extends('layouts.app')

@section('title', 'Incident Issue Register')

@section('content')

<div class="container-fluid py-4">

    {{-- Page Header --}}
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="fw-bold">
                <i class="bi bi-exclamation-triangle me-2"></i>
                Incident register
            </h2>

            <p class="text-muted">
                Manage all incident registers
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
                Incident Issue Register
            </h5>

            @if(auth()->user()->role != 2)
                <a href="{{ route('incident_issue_register.create') }}" class="btn btn-primary">               
                    <i class="fas fa-plus"></i>
                    Add Incident
                </a>

            @endif

        </div>

        <div class="card-body">

            {{-- Tabs --}}

            <ul class="nav nav-tabs" id="incidentTabs">

                <li class="nav-item">
                    <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#openTab">                                                   
                        Open
                        <span class="badge bg-danger">
                            {{ $openIncidents->count() }}
                        </span>
                    </button>
                </li>

                <li class="nav-item">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#attendTab">                                                    
                        Attended
                        <span class="badge bg-warning">
                            {{ $attendIncidents->count() }}
                        </span>
                    </button>
                </li>

                <li class="nav-item">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#closeTab">
                        Closed
                        <span class="badge bg-success">
                            {{ $closeIncidents->count() }}
                        </span>
                    </button>
                </li>

            </ul>


            <div class="tab-content mt-3">

                {{-- OPEN --}}

                <div class="tab-pane fade show active" id="openTab">   
                    
                     {{-- OPEN --}}
                    @if(in_array(auth()->user()->role, [0, 1]))
                    <div class="d-flex justify-content-end mb-3">
                        <a href="{{ route('incident_issue_register.export', 'Open') }}"
                        class="btn btn-success btn-sm">
                            <i class="fas fa-file-excel"></i>
                            Export Open Incidents
                        </a>
                    </div>
                    @endif

                    @include(
                        'incident-issue-register.partials.table',
                        [
                            'incidents' => $openIncidents,
                            'status' => 'Open'
                        ]
                    )

                </div>


                {{-- ATTEND --}}

                <div class="tab-pane fade" id="attendTab">     
                    @if(in_array(auth()->user()->role, [0, 1]))               
                    <div class="d-flex justify-content-end mb-3">
                        <a href="{{ route('incident_issue_register.export', 'Attend') }}" class="btn btn-success btn-sm">                     
                            <i class="fas fa-file-excel"></i>
                            Export Attended Incidents
                        </a>
                    </div>
                    @endif
                    @include(
                        'incident-issue-register.partials.table',
                        [
                            'incidents' => $attendIncidents,
                            'status' => 'Attend'
                        ]
                    )

                </div>


                {{-- CLOSE --}}

                <div class="tab-pane fade" id="closeTab">                    

                    @if(in_array(auth()->user()->role, [0, 1]))  
                    <div class="d-flex justify-content-end mb-3">
                        <a href="{{ route('incident_issue_register.export', 'Close') }}" class="btn btn-success btn-sm">                       
                            <i class="fas fa-file-excel"></i>
                            Export Closed Incidents
                        </a>
                    </div>
                    @endif
                    @include(
                        'incident-issue-register.partials.table',
                        [
                            'incidents' => $closeIncidents,
                            'status' => 'Close'
                        ]
                    )

                </div>

            </div>

        </div>

    </div>


    {{-- Incident Modal --}}

    <div class="modal fade" id="incidentModal" tabindex="-1">        

        <div class="modal-dialog modal-lg modal-dialog-centered">

            <div class="modal-content">
                <div class="modal-header">

                    <h5 class="modal-title" id="incidentModalTitle">                      
                        Incident Details
                    </h5>

                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>                                                                 

                </div>

                <div class="modal-body">

                    <input type="hidden" id="incident_id">
                        
                    <div class="row">

                        <div class="col-md-6 mb-3">
                            <strong>Call ID:</strong>
                            <div id="modal_call_id">-</div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <strong>Status:</strong>
                            <div id="modal_status">-</div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <strong>Asset Model:</strong>
                            <div id="modal_asset_model">-</div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <strong>Tag No:</strong>
                            <div id="modal_tag_no">-</div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <strong>Serial No:</strong>
                            <div id="modal_serial_no">-</div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <strong>Custodian:</strong>
                            <div id="modal_custodian">-</div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <strong>Issue Category:</strong>
                            <div id="modal_category">-</div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <strong>Call Generated:</strong>
                            <div id="modal_generated">-</div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <strong>Call Attended:</strong>
                            <div id="modal_attended">-</div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <strong>Call Closed:</strong>
                            <div id="modal_closed">-</div>
                        </div>

                    </div>

                    <hr>

                    <div class="mb-3">

                        <label class="form-label fw-bold">
                            Complaint received from User
                            <span class="badge bg-secondary ms-2">Read Only</span>
                        </label>

                        <textarea id="modal_remarks" class="form-control bg-light text-muted" rows="4" readonly style="cursor: not-allowed; resize: none;"
                        placeholder="Original remarks provided by Call Coordinator"></textarea>
                            
                        <small class="text-muted">
                            <i class="fas fa-info-circle"></i>
                            Original remarks provided during call generation. Cannot be modified.
                        </small>                               
                    </div>

                    <div class="mb-3">

                        <label class="form-label fw-bold">
                            Remarks of Service Engineer <span class="badge bg-primary ms-2" id="incidentRemarksBadge">Editable</span>
                        </label>

                        <textarea id="modal_engineer_remarks" class="form-control" rows="4" readonly placeholder="Enter remarks after checking the issue..."></textarea>
                        <small class="text-primary">
                            <i class="fas fa-edit"></i>
                            Service Engineer can update these remarks during Attend and Close.
                        </small>
                    </div>
                    
                </div>

                <div class="modal-footer">

                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">                                       
                        Cancel
                    </button>

                    @if(auth()->user()->role == 2)

                        <button type="button" class="btn btn-primary" id="incidentActionBtn">                                                       
                            Save
                        </button>

                    @endif

                </div>

            </div>

        </div>

    </div>

    {{-- Update Remarks --}}

    <div class="modal fade" id="updateEngineerRemarksModal" tabindex="-1">

        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        Update Engineer Remarks
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" id="update_remarks_incident_id">
                    <div class="mb-3">
                        <label class="form-label fw-bold">
                            Remarks of Service Engineer
                        </label>

                        <textarea id="update_engineer_remarks" class="form-control" rows="5" placeholder="Enter engineer remarks..."></textarea>                                  
                        <small class="text-muted">
                            Updating remarks will not close this incident.
                        </small>
                    </div>
                </div>

                <div class="modal-footer">

                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="button" class="btn btn-primary" id="saveEngineerRemarks">
                        <i class="fas fa-save"></i> Update Remarks
                    </button>
                </div>
            </div>

        </div>

    </div>

    {{-- Change Assigned Engineer Modal --}}

    <div class="modal fade" id="changeEngineerModal" tabindex="-1"
        aria-labelledby="changeEngineerModalLabel" aria-hidden="true">

        <div class="modal-dialog modal-md modal-dialog-centered">

            <div class="modal-content">

                <div class="modal-header">

                    <h5 class="modal-title" id="changeEngineerModalLabel">
                        Change Assigned Engineer
                    </h5>

                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">                                                                        
                    </button>

                </div>

                <div class="modal-body">

                    <input type="hidden" id="change_engineer_incident_id">
                    <div class="mb-3">
                        <label class="form-label">
                            Current Engineer
                        </label>
                        <input type="text" class="form-control" id="current_engineer_name" readonly>                                                                           
                    </div>


                    <div class="mb-3">

                        <label for="new_engineer_id" class="form-label">
                            Select New Engineer <span class="text-danger">*</span>
                        </label>

                        <select class="form-select" id="new_engineer_id">
                                
                            <option value="">
                                Select Engineer
                            </option>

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

                    <button type="button" class="btn btn-primary" id="changeEngineerBtn">                                              
                        Save
                    </button>
                </div>

            </div>

        </div>

    </div>
</div>

@push('scripts')

<script>

   /*
    |--------------------------------------------------------------------------
    | Auto Refresh Incident Issue Register
    |--------------------------------------------------------------------------
    | Pause auto-refresh while an incident modal is open.
    |--------------------------------------------------------------------------
    */

    let incidentRefreshTimer = setInterval(function () {

        // Do not reload while either modal is open
        if (
            $('#incidentModal').hasClass('show') ||
            $('#changeEngineerModal').hasClass('show') ||
            $('#updateEngineerRemarksModal').hasClass('show')
        ) {
            return;
        }

        location.reload();

    }, 60000);

    $(document).ready(function () {

        // Keep active tab after pagination reload
        let activeTab = localStorage.getItem('activeIncidentTab');

        if (activeTab) {
            let tabButton = document.querySelector(
                '[data-bs-target="' + activeTab + '"]'
            );

            if (tabButton) {
                new bootstrap.Tab(tabButton).show();
            }
        }

        // Save active tab
        $('#incidentTabs button[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
            let target = $(e.target).attr('data-bs-target');
            localStorage.setItem('activeIncidentTab', target);
        });

    });

    /*
    |--------------------------------------------------------------------------
    | Update Engineer Remarks Modal
    |--------------------------------------------------------------------------
    */

    // Pause auto refresh when Update Remarks modal opens
    $('#updateEngineerRemarksModal').on('shown.bs.modal', function () {
        clearInterval(incidentRefreshTimer);
    });

    // Resume auto refresh when Update Remarks modal closes
    $('#updateEngineerRemarksModal').on('hidden.bs.modal', function () {

        clearInterval(incidentRefreshTimer);

        incidentRefreshTimer = setInterval(function () {

            if (
                $('#incidentModal').hasClass('show') ||
                $('#changeEngineerModal').hasClass('show') ||
                $('#updateEngineerRemarksModal').hasClass('show')
            ) {
                return;
            }

            location.reload();

        }, 60000);

    });

    /*
    |--------------------------------------------------------------------------
    | Open Update Engineer Remarks Modal
    |--------------------------------------------------------------------------
    */

    $(document).on('click', '.update-engineer-remarks-btn', function () {

        let incidentId = $(this).data('id');
        let remarks = $(this).attr('data-remarks') || '';

        // Set incident ID
        $('#update_remarks_incident_id').val(incidentId);

        // Load existing engineer remarks
        $('#update_engineer_remarks').val(remarks);

        // Open modal
        let modal = new bootstrap.Modal(
            document.getElementById('updateEngineerRemarksModal')
        );
        modal.show();

    });

    /*
    |--------------------------------------------------------------------------
    | Save Updated Engineer Remarks
    |--------------------------------------------------------------------------
    */

    $('#saveEngineerRemarks').on('click', function () {

        let incidentId = $('#update_remarks_incident_id').val();
        let remarks = $('#update_engineer_remarks').val().trim();
        let button = $(this);

        if (!remarks) {

            Swal.fire({
                icon: 'warning',
                title: 'Remarks Required',
                text: 'Please enter engineer remarks.',
                confirmButtonText: 'OK'
            });

            return;
        }

        $.ajax({
            url: "{{ url('incident-issue-register/update-remarks') }}/" + incidentId ,
            type: "POST",
            data: {
                _token: "{{ csrf_token() }}",
                engineer_remarks: remarks
            },

            beforeSend: function () {
                button.prop('disabled', true).html(
                    '<i class="fas fa-spinner fa-spin"></i> Updating...'
                );

            },

            success: function (response) {

                if (response.status) {
                    $('#updateEngineerRemarksModal').modal('hide');
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: response.message,
                        confirmButtonText: 'OK'
                    }).then(function () {
                        // Reload while retaining the Attended tab
                        location.reload();
                    });

                } else {

                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message ?? 'Unable to update remarks.',
                        confirmButtonText: 'OK'
                    });

                }

            },

            error: function (xhr) {

                let message = 'Something went wrong.';

                if (xhr.responseJSON?.message) {
                    message = xhr.responseJSON.message;
                }

                if (xhr.responseJSON?.errors?.engineer_remarks) {
                    message = xhr.responseJSON.errors.engineer_remarks[0];
                }

                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: message,
                    confirmButtonText: 'OK'
                });

            },

            complete: function () {
                button.prop('disabled', false).html(
                    '<i class="fas fa-save"></i> Update Remarks'
                );
            }

        });

    });

    
    /*
    |--------------------------------------------------------------------------
    | Pause / Resume Auto Refresh on Modal Open / Close
    |--------------------------------------------------------------------------
    */

    // Incident Details / Attend / Close Modal
    $('#incidentModal').on('shown.bs.modal', function () {
        clearInterval(incidentRefreshTimer);
    });

    $('#incidentModal').on('hidden.bs.modal', function () {

        clearInterval(incidentRefreshTimer);

        incidentRefreshTimer = setInterval(function () {

            if (
                $('#incidentModal').hasClass('show') ||
                $('#changeEngineerModal').hasClass('show')
            ) {
                return;
            }
            location.reload();
        }, 60000);

    });


    // Change Engineer Modal
    $('#changeEngineerModal').on('shown.bs.modal', function () {
        clearInterval(incidentRefreshTimer);
    });

    $('#changeEngineerModal').on('hidden.bs.modal', function () {

        clearInterval(incidentRefreshTimer);

        incidentRefreshTimer = setInterval(function () {

            if (
                $('#incidentModal').hasClass('show') ||
                $('#changeEngineerModal').hasClass('show')
            ) {
                return;
            }

            location.reload();

        }, 60000);

    });

    $(document).on('click', '.incident-status-btn', function () {

        let id = $(this).data('id');
        let status = $(this).data('status');

        $('#incident_id').val(id);

        $.ajax({

            url: "{{ url('incident-issue-register') }}/" + id + "/details",
            type: "GET",

            success: function (response) {

                if (!response.status) {

                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message,
                        confirmButtonText: 'OK'
                    });

                    return;
                }

                let data = response.data;

                $('#modal_call_id').text(data.call_id);
                $('#modal_status').text(data.status);
                $('#modal_asset_model').text(data.asset_model);
                $('#modal_tag_no').text(data.tag_no);
                $('#modal_serial_no').text(data.serial_no);
                $('#modal_custodian').text(data.custodian);
                $('#modal_category').text(data.category);

                $('#modal_generated').text(
                    data.call_generated_at ?? '-'
                );

                $('#modal_attended').text(
                    data.call_attended_at ?? '-'
                );

                $('#modal_closed').text(
                    data.call_closed_at ?? '-'
                );

                $('#modal_remarks').val(
                    data.remarks ?? ''
                );

                $('#modal_engineer_remarks').val(data.engineer_remarks ?? '');


                /*
                |--------------------------------------------------------------------------
                | Engineer Action
                |--------------------------------------------------------------------------
                */

                @if(auth()->user()->role == 2)

                    if (status === 'Open') {
                        $('#incidentModalTitle').text('Attend Incident');                            
                        $('#incidentActionBtn').text('Attend Call').removeClass('btn-success').addClass('btn-primary').show();
                        $('#modal_engineer_remarks').prop('readonly', false);      
                        $('#incidentRemarksBadge').text('Editable').removeClass('bg-secondary').addClass('bg-primary');                           
                    }

                    else if (status === 'Attend') {
                        $('#incidentModalTitle').text('Close Incident');                            
                        $('#incidentActionBtn').text('Close Call').removeClass('btn-primary').addClass('btn-success').show();

                         // Allow engineer to edit remarks before closing
                        $('#modal_engineer_remarks').prop('readonly', false);    
                        $('#incidentRemarksBadge').text('Editable').removeClass('bg-secondary').addClass('bg-primary');                                
                    }

                    else {
                        $('#incidentModalTitle').text('Incident Details');                          
                        $('#incidentActionBtn').hide();                          
                        $('#modal_engineer_remarks').prop('readonly', true);        
                        $('#incidentRemarksBadge').text('Read Only').removeClass('bg-primary').addClass('bg-secondary');                   
                    }

                @else
                    $('#incidentModalTitle').text('Incident Details');                      
                    $('#incidentActionBtn').hide();                       
                    $('#modal_remarks').prop('readonly', true);  
                    $('#modal_engineer_remarks').prop('readonly', true);   
                    $('#incidentRemarksBadge').text('Read Only').removeClass('bg-primary').addClass('bg-secondary');                  
                @endif


                let modal = new bootstrap.Modal(
                    document.getElementById('incidentModal')
                );

                modal.show();
            },

            error: function () {

                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Unable to fetch incident details.',
                    confirmButtonText: 'OK'
                });

            }

        });

    });


    /*
    |--------------------------------------------------------------------------
    | Attend / Close
    |--------------------------------------------------------------------------
    */

    $('#incidentActionBtn').on('click', function () {

        let id = $('#incident_id').val();
        let remarks = $('#modal_engineer_remarks').val().trim();
        let status = $('#modal_status').text().trim();

        if (!remarks) {

            Swal.fire({
                icon: 'warning',
                title: 'Issue Details Required',
                text: 'Issue details cannot be empty.',
                confirmButtonText: 'OK'
            });

            return;
        }


        let actionUrl = '';

        if (status === 'Open') {
            actionUrl = "{{ url('incident-issue-register') }}/" + id + "/attend";                                              
        }

        else if (status === 'Attend') {
            actionUrl = "{{ url('incident-issue-register') }}/" + id + "/close";                                          
        }

        else {
            return;
        }


        $.ajax({
            url: actionUrl,
            type: "POST",
            data: {
                _token: "{{ csrf_token() }}",
                remarks: remarks
            },


            beforeSend: function () {
                $('#incidentActionBtn')
                    .prop('disabled', true)
                    .text('Saving...');
            },


            success: function (response) {

                if (response.status) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: response.message,
                        confirmButtonText: 'OK'
                    }).then(function () {
                        location.reload();
                    });
                }

                else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message ?? 'Unable to update incident.',
                        confirmButtonText: 'OK'
                    });

                }

            },


            error: function (xhr) {

                let message = 'Something went wrong.';

                if (xhr.responseJSON?.message) {
                    message = xhr.responseJSON.message;
                }

                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: message,
                    confirmButtonText: 'OK'
                });
            },

            complete: function () {
                $('#incidentActionBtn').prop('disabled', false);                 
            }

        });

    });

    /*
    |--------------------------------------------------------------------------
    | Open Change Engineer Modal
    |--------------------------------------------------------------------------
    */

    $(document).on('click', '.assigned-engineer-btn', function () {

        let incidentId = $(this).data('id');
        let engineerId = $(this).data('engineer-id');
        let engineerName = $(this).data('engineer-name');

        $('#change_engineer_incident_id').val(incidentId);

        $('#current_engineer_name').val(engineerName);

        /*
        |--------------------------------------------------------------------------
        | Reset dropdown
        |--------------------------------------------------------------------------
        */

        $('#new_engineer_id').val('');

        /*
        |--------------------------------------------------------------------------
        | Hide current engineer from dropdown
        |--------------------------------------------------------------------------
        */

        $('#new_engineer_id option').show();
        $('#new_engineer_id option[value="' + engineerId + '"]').hide();

        /*
        |--------------------------------------------------------------------------
        | Open modal
        |--------------------------------------------------------------------------
        */

        let modal = new bootstrap.Modal(
            document.getElementById('changeEngineerModal')
        );

        modal.show();

    });

    /*
    |--------------------------------------------------------------------------
    | Save Changed Engineer
    |--------------------------------------------------------------------------
    */

    $('#changeEngineerBtn').on('click', function () {

        let incidentId = $('#change_engineer_incident_id').val();
        let newEngineerId = $('#new_engineer_id').val();

        if (!newEngineerId) {

            Swal.fire({
                icon: 'warning',
                title: 'Engineer Required',
                text: 'Please select an engineer.',
                confirmButtonText: 'OK'
            });

            return;
        }

        let button = $('#changeEngineerBtn');

        $.ajax({

            url: "{{ url('incident-issue-register') }}/" + incidentId + "/change-engineer",                         
            type: "POST",
            data: {
                _token: "{{ csrf_token() }}",
                support_user_id: newEngineerId
            },

            beforeSend: function () { button.prop('disabled', true).text('Saving...'); }, 
                                                
            success: function (response) {

                if (response.status) {

                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: response.message,
                        confirmButtonText: 'OK'
                    }).then(function () {
                        location.reload();
                    });

                } else {

                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message ?? 'Unable to change engineer.',
                        confirmButtonText: 'OK'
                    });
                }
            },


            error: function (xhr) {

                let message = 'Something went wrong.';

                if (xhr.responseJSON?.message) {
                    message = xhr.responseJSON.message;
                }

                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: message,
                    confirmButtonText: 'OK'
                });

            },

            complete: function () {
                button.prop('disabled', false).text('Save');                                
            }

        });

    });

</script>

@endpush
@endsection
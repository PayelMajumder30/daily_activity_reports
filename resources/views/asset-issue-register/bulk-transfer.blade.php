@extends('layouts.app')
@section('title', 'Asset Bulk Transfer')
@section('content')

<div class="container-fluid py-4">


    {{-- Header --}}

    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="fw-bold">
                <i class="bi bi-arrow-left-right"></i>
                Asset Bulk Transfer
            </h2>

        </div>

        <div class="col-md-4 text-end">
            <h6 class="text-secondary">
                {{ now()->format('d M Y') }}
            </h6>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6>
           
             Transfer multiple issued assets from one custodian to another in a single operation.
        </h6>

       
    </div>

    {{-- Existing Custodian Search --}}
    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center p-2">
            <strong>Search Existing Custodian</strong>
            <a href="{{ route('asset-issue-register.index') }}" class="btn btn-secondary btn-sm">           
                <i class="bi bi-arrow-left"></i> Back
            </a>
        </div>

        <div class="card-body">
            <div class="row align-items-end">

                <div class="col-md-6">
                    <label class="form-label">
                        Existing Custodian <span class="text-danger">*</span>
                    </label>

                    <select id="from_custodian_id" class="form-select">
                        <option value="">Search Custodian</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <button type="button" id="searchAssetsBtn" class="btn btn-primary">                          
                        <i class="bi bi-search"></i> Search Assets
                    </button>
                </div>

            </div>
        </div>
    </div>


    {{-- Asset Preview --}}
    <div class="card mb-3 d-none" id="assetPreviewCard">

        <div class="card-header d-flex justify-content-between align-items-center">

            <strong>Custodian Asset Details</strong>
            <span class="badge bg-primary" id="assetCount">
                0 Assets
            </span>

        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle" id="bulkAssetTable">           
                    <thead class="table-light">
                        <tr>
                            <th width="40">
                                <input type="checkbox" id="selectAllAssets">
                            </th>
                            <th>SL</th>
                            <th>Asset Tag</th>
                            <th>Asset Type</th>
                            <th>Asset Model</th>
                            <th>Serial No.</th>
                            <th>Department</th>
                            <th>Section</th>
                            <th>Issue Date</th>
                        </tr>
                    </thead>

                    <tbody id="bulkAssetTableBody">
                        <tr>
                            <td colspan="9" class="text-center">
                                Search a custodian to view assets.
                            </td>
                        </tr>
                    </tbody>

                </table>

            </div>

            <div class="mt-3 d-flex justify-content-between align-items-center">

                <div>
                    <strong>Selected Assets:</strong>
                    <span id="selectedAssetCount" class="text-primary">0</span>
                </div>

                <button type="button" id="showTransferFormBtn" class="btn btn-warning" disabled>                     
                    <i class="bi bi-arrow-left-right"></i>
                    Transfer Selected Assets
                </button>

            </div>

        </div>
    </div>


    {{-- New Custodian Transfer Form --}}
    <div class="card d-none" id="bulkTransferFormCard">

        <div class="card-header">
            <strong>
                <i class="bi bi-person-plus"></i>
                Transfer Selected Assets To
            </strong>
        </div>

        <div class="card-body">

            <form id="bulkTransferForm">

                @csrf

                <input type="hidden" name="from_custodian_id" id="form_from_custodian_id">
                       
                <div class="row">

                    {{-- New Custodian --}}
                    <div class="col-md-6 mb-3">
                        <label class="form-label">
                            New Custodian <span class="text-danger">*</span>
                        </label>

                        <select name="to_custodian_id" id="to_custodian_id" class="form-select" required>
                            <option value="">Select New Custodian</option>
                        </select>
                    </div>

                    {{-- Employee ID --}}
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Employee ID</label>
                        <input type="text" id="new_emp_id" class="form-control" readonly>                               
                    </div>

                    {{-- Designation --}}
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Designation</label>
                        <input type="text" id="new_designation" class="form-control" readonly>                              
                    </div>

                    {{-- Department --}}
                    <div class="col-md-6 mb-3">
                        <label class="form-label">
                            Asset Department <span class="text-danger">*</span>
                        </label>

                        <select name="discipline_id" id="new_discipline_id" class="form-select" required>                              

                            <option value="">Select Department</option>

                            @foreach($disciplines as $discipline)
                                <option value="{{ $discipline->id }}">
                                    {{ $discipline->name }}
                                </option>
                            @endforeach

                        </select>
                    </div>

                    {{-- Section --}}
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Asset Section</label>

                        <select name="dept_section_id" id="new_dept_section_id" class="form-select">
                            <option value="">Select Section</option>
                        </select>
                    </div>

                    {{-- Transfer Date --}}
                    <div class="col-md-6 mb-3">
                        <label class="form-label">
                            Transfer Date <span class="text-danger">*</span>
                        </label>

                        <input type="date" name="transfer_date" class="form-control" value="{{ date('Y-m-d') }}" required>       
                    </div>

                    {{-- Remarks --}}
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Remarks</label>

                        <textarea name="remarks" class="form-control" rows="2" placeholder="Enter transfer remarks"></textarea>               
                    </div>

                </div>

                <div class="d-flex justify-content-end gap-2">

                    <button type="button" id="cancelBulkTransferBtn" class="btn btn-secondary">                   
                        Cancel
                    </button>

                    <button type="submit" id="confirmBulkTransferBtn" class="btn btn-warning">                   

                        <i class="bi bi-arrow-left-right"></i>
                        Confirm Bulk Transfer

                    </button>

                </div>

            </form>

        </div>
    </div>
</div>

@push('scripts')

<script>
$(document).ready(function () {

    let selectedAssets = [];

    // -----------------------------------------
    // Select2: Existing Custodian
    // -----------------------------------------

    $('#from_custodian_id').select2({
        placeholder: 'Search Existing Custodian',
        allowClear: true,
        width: '100%',
        ajax: {
            url: "{{ route('asset-issue-register.bulk-transfer.custodians') }}",
            dataType: 'json',
            delay: 300,
            data: function (params) {
                return {
                    q: params.term
                };
            },
            processResults: function (data) {
                return data;
            },
            cache: true
        }
    });


    // -----------------------------------------
    // Select2: New Custodian
    // -----------------------------------------

    $('#to_custodian_id').select2({
        placeholder: 'Search New Custodian',
        allowClear: true,
        width: '100%',
        ajax: {
            url: "{{ route('asset-issue-register.bulk-transfer.custodians') }}",
            dataType: 'json',
            delay: 300,
            data: function (params) {
                return {
                    q: params.term
                };
            },
            processResults: function (data) {
                return data;
            },
            cache: true
        }
    });


    // -----------------------------------------
    // Search Existing Custodian Assets
    // -----------------------------------------

    $('#searchAssetsBtn').on('click', function () {

        let custodianId = $('#from_custodian_id').val();

        if (!custodianId) {
            Swal.fire('Required', 'Please select an existing custodian.', 'warning');
            return;
        }

        let btn = $(this);

        btn.prop('disabled', true)
           .html('<span class="spinner-border spinner-border-sm"></span> Loading...');

        $('#assetPreviewCard').removeClass('d-none');
        $('#bulkTransferFormCard').addClass('d-none');

        $('#bulkAssetTableBody').html(`
            <tr>
                <td colspan="9" class="text-center">
                    Loading assets...
                </td>
            </tr>
        `);

        $.ajax({

            url: "{{ url('asset-issue-register/bulk-transfer/assets') }}/" + custodianId,
            type: "GET",

            success: function (response) {

                selectedAssets = [];

                $('#selectAllAssets').prop('checked', false);

                let assets = response.assets;

                $('#bulkAssetTableBody').empty();

                if (!assets.length) {

                    $('#bulkAssetTableBody').html(`
                        <tr>
                            <td colspan="9" class="text-center text-danger">
                                No issued assets found for this custodian.
                            </td>
                        </tr>
                    `);

                    $('#assetCount').text('0 Assets');

                    updateSelectedCount();

                    return;
                }

                $.each(assets, function (index, asset) {

                    let row = `
                        <tr>
                            <td>
                                <input type="checkbox" class="asset-checkbox" value="${asset.id}">         
                            </td>

                            <td>${index + 1}</td>
                            <td>${escapeHtml(asset.tag_no)}</td>
                            <td>${escapeHtml(asset.asset_type)}</td>
                            <td>${escapeHtml(asset.asset_model)}</td>
                            <td>${escapeHtml(asset.serial_no)}</td>
                            <td>${escapeHtml(asset.department)}</td>
                            <td>${escapeHtml(asset.section)}</td>
                            <td>${escapeHtml(asset.issued_date)}</td>
                        </tr>
                    `;

                    $('#bulkAssetTableBody').append(row);

                });

                $('#assetCount').text(assets.length + ' Assets');

                updateSelectedCount();

            },

            error: function (xhr) {

                Swal.fire(
                    'Error',
                    xhr.responseJSON?.message || 'Unable to load assets.',
                    'error'
                );

            },

            complete: function () {

                btn.prop('disabled', false)
                   .html('<i class="bi bi-search"></i> Search Assets');

            }

        });

    });


    // -----------------------------------------
    // Escape dynamic text before inserting HTML
    // -----------------------------------------

    function escapeHtml(value) {

        return $('<div>').text(value ?? '-').html();

    }


    // -----------------------------------------
    // Select All Assets
    // -----------------------------------------

    $('#selectAllAssets').on('change', function () {

        let checked = $(this).is(':checked');

        $('.asset-checkbox').prop('checked', checked);

        updateSelectedCount();

    });


    // -----------------------------------------
    // Individual Asset Selection
    // -----------------------------------------

    $(document).on('change', '.asset-checkbox', function () {

        let total = $('.asset-checkbox').length;

        let checked = $('.asset-checkbox:checked').length;

        $('#selectAllAssets').prop(
            'checked',
            total > 0 && total === checked
        );

        updateSelectedCount();

    });


    function updateSelectedCount() {

        selectedAssets = $('.asset-checkbox:checked')
            .map(function () {
                return $(this).val();
            })
            .get();

        $('#selectedAssetCount').text(selectedAssets.length);

        $('#showTransferFormBtn').prop(
            'disabled',
            selectedAssets.length === 0
        );

    }


    // -----------------------------------------
    // Show Transfer Form
    // -----------------------------------------

    $('#showTransferFormBtn').on('click', function () {

        if (selectedAssets.length === 0) {

            Swal.fire('Required', 'Please select at least one asset.', 'warning');

            return;
        }

        $('#form_from_custodian_id').val(
            $('#from_custodian_id').val()
        );

        $('#bulkTransferFormCard').removeClass('d-none');

        $('html, body').animate({
            scrollTop: $('#bulkTransferFormCard').offset().top - 80
        }, 400);

    });


    // -----------------------------------------
    // New Custodian Selection
    // -----------------------------------------

    $('#to_custodian_id').on('select2:select', function (e) {

        let id = e.params.data.id;

        $.get("{{ url('asset-issue-register/bulk-transfer/custodians') }}", {
            id: id,
            details: 1
        }, function (response) {

            // Filled by the details endpoint below
            $('#new_emp_id').val(response.emp_id || '');
            $('#new_designation').val(response.designation || '');

        });

    });


    $('#to_custodian_id').on('select2:clear', function () {

        $('#new_emp_id, #new_designation').val('');

    });


    // -----------------------------------------
    // Department -> Section
    // -----------------------------------------

    $('#new_discipline_id').on('change', function () {

        let disciplineId = $(this).val();

        $('#new_dept_section_id')
            .html('<option value="">Loading...</option>');

        if (!disciplineId) {

            $('#new_dept_section_id')
                .html('<option value="">Select Section</option>');

            return;
        }

        $.get("{{ route('asset-issue-register.bulk-transfer.sections') }}", {
            discipline_id: disciplineId
        }, function (response) {

            let options = '<option value="">Select Section</option>';

            $.each(response, function (index, section) {

                options += `<option value="${section.id}">
                    ${escapeHtml(section.section_name)}
                </option>`;

            });

            $('#new_dept_section_id').html(options);

        });

    });


    // -----------------------------------------
    // Cancel Transfer Form
    // -----------------------------------------

    $('#cancelBulkTransferBtn').on('click', function () {

        $('#bulkTransferFormCard').addClass('d-none');

    });


    // -----------------------------------------
    // Final Bulk Transfer
    // -----------------------------------------

    $('#bulkTransferForm').on('submit', function (e) {

        e.preventDefault();

        if (selectedAssets.length === 0) {

            Swal.fire('Required', 'Please select assets to transfer.', 'warning');

            return;
        }

        let newCustodian = $('#to_custodian_id').val();

        if (!newCustodian) {

            Swal.fire('Required', 'Please select the new custodian.', 'warning');

            return;
        }

        let formData = new FormData(this);

        selectedAssets.forEach(function (id) {
            formData.append('issue_ids[]', id);
        });

        Swal.fire({

            title: 'Confirm Bulk Transfer?',
            text: 'Are you sure you want to transfer ' +
                  selectedAssets.length + ' selected asset(s)?',

            icon: 'warning',

            showCancelButton: true,

            confirmButtonColor: '#f0ad4e',
            cancelButtonColor: '#6c757d',

            confirmButtonText: 'Yes, Transfer'

        }).then(function (result) {

            if (!result.isConfirmed) {
                return;
            }

            let btn = $('#confirmBulkTransferBtn');

            btn.prop('disabled', true)
               .html('<span class="spinner-border spinner-border-sm"></span> Transferring...');

            $.ajax({

                url: "{{ route('asset-issue-register.bulk-transfer.store') }}",

                type: "POST",

                data: formData,

                processData: false,

                contentType: false,

                success: function (response) {

                    Swal.fire(
                        'Success',
                        response.message,
                        'success'
                    ).then(function () {

                        window.location.href =
                            "{{ route('asset-issue-register.index') }}";

                    });

                },

                error: function (xhr) {

                    let message = xhr.responseJSON?.message
                        || 'Something went wrong.';

                    if (xhr.responseJSON?.errors) {

                        message = Object.values(xhr.responseJSON.errors)
                            .flat()
                            .join('<br>');

                    }

                    Swal.fire({
                        title: 'Transfer Failed',
                        html: message,
                        icon: 'error'
                    });

                },

                complete: function () {

                    btn.prop('disabled', false)
                       .html('<i class="bi bi-arrow-left-right"></i> Confirm Bulk Transfer');

                }

            });

        });

    });

});
</script>

@endpush
@endsection
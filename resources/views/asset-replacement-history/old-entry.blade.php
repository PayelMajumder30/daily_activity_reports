
@extends('layouts.app')
@section('title', 'Old replacement')
@section('content')

    <div class="container-fluid py-4">

        {{-- =========================================================
            1. SEARCH EXISTING ASSETS
        ========================================================== --}}

        <div class="card shadow border-0">

            <div class="card-header bg-white">

                <h5 class="mb-0">
                    <i class="bi bi-search"></i>
                    Search Existing Assets
                </h5>

                <small class="text-muted">
                    Search for assets whose historical replacement details need to be entered.
                </small>

            </div>

            <div class="card-body">

                <form method="GET"
                    action="{{ route('asset-replacement.old-entry') }}">

                    <div class="row align-items-end">

                        {{-- Asset Model --}}
                        <div class="col-md-5 mb-3">

                            <label class="form-label">Asset Model</label>

                            <select name="asset_model_id" id="search_asset_model" class="form-select">
                                                                       
                                <option value="">All Models</option>

                                @foreach($assetModels as $model)

                                    <option value="{{ $model->id }}"
                                        {{ request('asset_model_id') == $model->id ? 'selected' : '' }}>

                                        {{ $model->model_name }}

                                    </option>

                                @endforeach

                            </select>

                        </div>

                        {{-- Serial Number --}}
                        <div class="col-md-5 mb-3">

                            <label class="form-label">Serial Number</label>
                            <input type="text" name="serial_no" class="form-control" placeholder="Enter serial number" value="{{ request('serial_no') }}">
                        </div>

                        {{-- Buttons --}}
                        <div class="col-md-2 mb-3">

                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search"></i>
                                Search

                            </button>

                            <a href="{{ route('asset-replacement.old-entry') }}" class="btn btn-secondary">                          
                                Reset
                            </a>

                        </div>

                    </div>

                </form>

            </div>

        </div>


        {{-- =========================================================
            2. SEARCH RESULTS
        ========================================================== --}}

        @if(request()->filled('asset_model_id') || request()->filled('serial_no'))

            <div class="card shadow-sm mt-4">

                <div class="card-header bg-light d-flex justify-content-between align-items-center flex-wrap">

                    <div>

                        <h5 class="mb-0">Search Results</h5>

                        <small class="text-muted">
                            Select one or more assets to add to the replacement form.
                        </small>

                    </div>

                    <span class="badge bg-primary">

                        {{ $assets->count() }} Assets Found

                    </span>

                </div>

                <div class="card-body">

                    <div class="table-responsive">

                        <table class="table table-bordered table-hover align-middle">

                            <thead class="table-dark">

                                <tr>

                                    <th width="50" class="text-center">

                                        <input type="checkbox" class="form-check-input" id="selectAllAssets">                                      

                                    </th>

                                    <th>SL No.</th>
                                    <th>Asset Tag</th>
                                    <th>Asset Type</th>
                                    <th>Current Model</th>
                                    <th>Current Serial No.</th>
                                    <th>Location</th>
                                    <th>Station</th>

                                </tr>

                            </thead>

                            <tbody>

                                @forelse($assets as $asset)

                                    <tr class="asset-result-row">

                                        <td class="text-center">

                                            <input type="checkbox" class="form-check-input asset-checkbox" value="{{ $asset->id }}" data-tag="{{ $asset->tag_no }}"                                                                                           
                                                data-type-id="{{ $asset->asset_type_id }}" data-type="{{ $asset->assetType->name ?? 'N/A' }}"                                                
                                                data-model="{{ $asset->assetModel->model_name ?? 'N/A' }}" data-serial="{{ $asset->serial_no ?? '' }}">                                             

                                        </td>

                                        <td>{{ $loop->iteration }}</td>

                                        <td>
                                            <strong>{{ $asset->tag_no }}</strong>
                                        </td>

                                        <td>
                                            {{ $asset->assetType->name ?? 'N/A' }}
                                        </td>

                                        <td>
                                            {{ $asset->assetModel->model_name ?? 'N/A' }}
                                        </td>

                                        <td>
                                            {{ $asset->serial_no ?: 'N/A' }}
                                        </td>

                                        <td>
                                            {{ $asset->location->name ?? 'N/A' }}
                                        </td>

                                        <td>
                                            {{ $asset->station->station_name ?? 'N/A' }}
                                        </td>

                                    </tr>

                                @empty

                                    <tr>

                                        <td colspan="8" class="text-center text-danger py-4">                                          
                                            <i class="bi bi-exclamation-circle"></i>
                                            No matching assets found.
                                        </td>

                                    </tr>

                                @endforelse

                            </tbody>

                        </table>

                    </div>

                    @if($assets->count())

                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">

                            <span class="text-muted" id="selectedAssetCount">
                                0 assets selected
                            </span>

                            <button type="button" class="btn btn-success" id="addSelectedAssetsBtn">                                                                   
                                <i class="bi bi-plus-circle"></i>
                                Add Selected Assets
                            </button>

                        </div>

                    @endif

                </div>

            </div>

        @endif


        {{-- =========================================================
            3. BULK HISTORICAL REPLACEMENT FORM
        ========================================================== --}}

        <div class="card shadow border-0 mt-4"
            id="bulkReplacementCard">

            <div class="card-header bg-success text-white d-flex justify-content-between align-items-center flex-wrap">

                <div>
                    <h5 class="mb-0">
                        <i class="bi bi-arrow-repeat"></i>
                        Multiple Asset Replacement
                    </h5>

                    <small>
                        Enter previous replacement details for each selected asset.
                    </small>
                </div>

                <a href="{{ route('replacement.history.index') }}" class="btn btn-light btn-sm">
                    <i class="bi bi-arrow-left"></i>
                    Back to Replacement History

                </a>

            </div>

            <div class="card-body">
                <form method="POST" action="{{ route('asset-replacement.old-entry.bulk-store') }}" id="bulkReplacementForm">                            
                    @csrf

                    {{-- Selected Asset Count --}}
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">

                        <h6 class="mb-0">

                            Selected Assets:

                            <span class="badge bg-primary" id="bulkAssetCount">                             
                                0
                            </span>

                        </h6>

                        <button type="button" class="btn btn-sm btn-outline-danger" id="clearAllAssetsBtn">                                                        
                            <i class="bi bi-trash"></i>
                            Remove All

                        </button>

                    </div>


                    {{-- Bulk Replacement Table --}}
                    <div class="table-responsive">

                        <table class="table table-bordered table-hover align-middle" id="bulkReplacementTable">                         
                            <thead class="table-dark">

                                <tr>

                                    <th>Asset Tag</th>
                                    <th>Current Model</th>
                                    <th>Current Serial No.</th>
                                    <th>
                                        Previous Model
                                        <small class="text-muted">(Optional)</small>
                                    </th>
                                    <th>Previous Serial No.</th>
                                    <th>
                                        Replacement Date
                                        <span class="text-danger">*</span>
                                    </th>

                                    <th>Remarks</th>
                                    <th>Action</th>

                                </tr>

                            </thead>

                            <tbody id="bulkReplacementBody">

                                {{-- Empty message --}}
                                <tr id="emptyBulkRow">

                                    <td colspan="8" class="text-center text-muted bulk-empty-state">                                    
                                        <i class="bi bi-inbox fs-3"></i>
                                        <p class="mb-0 mt-2">
                                            No assets added yet.
                                        </p>

                                        <small>
                                            Search and select assets above to begin.
                                        </small>

                                    </td>

                                </tr>

                            </tbody>

                        </table>

                    </div>


                    {{-- Bottom Buttons --}}
                    <div class="text-end mt-4">

                        <a href="{{ route('asset-replacement.old-entry') }}" class="btn btn-secondary">                  
                            <i class="bi bi-x-circle"></i>
                            Cancel
                        </a>

                        <button type="button" class="btn btn-success" id="saveBulkReplacementBtn">                                                            
                            <i class="bi bi-save"></i>
                            Save All Replacements
                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>


 @push('scripts')
    <script>
        $(document).ready(function () {

            $('#search_asset_model').select2({
                placeholder: 'Select Asset Model',
                allowClear: true,
                width: '100%'
            });

        });

        $(document).ready(function () {

            /*
            |--------------------------------------------------------------------------
            | Data from Laravel
            |--------------------------------------------------------------------------
            */

            const oldModelsByType = @json($oldAssetModelOptions);
            const retryRows = @json($retryRows);
            const retryAssetData = @json($retryAssetData);
            const today = "{{ now()->format('Y-m-d') }}";
            let rowIndex = 0;
            let addedAssetIds = new Set();


            /*
            |--------------------------------------------------------------------------
            | Initialize Search Select2
            |--------------------------------------------------------------------------
            */

            $('#search_asset_model').select2({
                placeholder: 'Select Asset Model',
                allowClear: true,
                width: '100%'

            });


            /*
            |--------------------------------------------------------------------------
            | Escape HTML
            |--------------------------------------------------------------------------
            */

            function escapeHtml(value) {
                return $('<div>').text(value ?? '').html();             
            }


            /*
            |--------------------------------------------------------------------------
            | Update Selected Asset Counts
            |--------------------------------------------------------------------------
            */

            function updateCounts() {

                const count = $('#bulkReplacementBody tr.asset-entry-row').length;
                $('#bulkAssetCount').text(count);
                $('#selectedAssetCount').text(
                    $('.asset-checkbox:checked').length + ' assets selected'
                );

                $('#emptyBulkRow').toggle(count === 0);

            }


            /*
            |--------------------------------------------------------------------------
            | Add Asset Row
            |--------------------------------------------------------------------------
            */

            function addAssetRow(asset, previous = {}) {

                const assetId = String(asset.id);

                // Prevent duplicate assets
                if (addedAssetIds.has(assetId)) {

                    return false;

                }

                // Get models belonging to this asset type
                const models = oldModelsByType[asset.asset_type_id] || [];

                let modelOptions = `
                    <option value="">Select Previous Model</option>
                `;

                models.forEach(function (model) {

                    modelOptions += `
                        <option value="${model.id}">
                            ${escapeHtml(model.model_name)}
                        </option>
                    `;

                });


                const index = rowIndex++;

                const oldSerial = previous.old_serial_no ?? '';

                const replacementDate = previous.replaced_at
                    ? String(previous.replaced_at).substring(0, 10)
                    : today;

                const remarks = previous.remarks ?? '';


                const row = `

                    <tr class="asset-entry-row" data-asset-id="${assetId}">
                        <td>

                            <input type="hidden" name="replacements[${index}][asset_inventory_id]" value="${assetId}">                 
                            <strong>
                                ${escapeHtml(asset.tag_no)}
                            </strong>
                        </td>

                        <td>

                            ${escapeHtml(asset.current_model)}

                        </td>


                        <td>
                            ${escapeHtml(asset.current_serial || 'N/A')}
                        </td>


                        <td style="min-width:190px">

                            <select name="replacements[${index}][old_asset_model_id]" class="form-select old-model-select">                            
                                ${modelOptions}
                            </select>

                        </td>


                        <td style="min-width:150px">
                            <input type="text" name="replacements[${index}][old_serial_no]" class="form-control" maxlength="50" value="${escapeHtml(oldSerial)}" placeholder="Previous serial">
                        </td>

                        <td style="min-width:150px">
                            <input type="date" name="replacements[${index}][replaced_at]" class="form-control" value="${escapeHtml(replacementDate)}" required>
                        </td>


                        <td style="min-width:180px">
                            <textarea name="replacements[${index}][remarks]" class="form-control" rows="1" maxlength="2000" placeholder="Optional remarks">${escapeHtml(remarks)}</textarea>
                        </td>


                        <td class="text-center">

                            <button type="button" class="btn btn-sm btn-outline-danger remove-asset-btn" title="Remove Asset">
                                <i class="bi bi-trash"></i>
                            </button>

                        </td>

                    </tr>

                `;


                $('#emptyBulkRow').hide();

                $('#bulkReplacementBody').append(row);


                // Initialize Select2 for previous model
                const newRow = $('#bulkReplacementBody tr.asset-entry-row').last();

                newRow.find('.old-model-select').val(previous.old_asset_model_id || '').select2({                     
                    placeholder: 'Select Previous Model',
                    allowClear: true,
                    width: '100%'
                });

                addedAssetIds.add(assetId);
                updateCounts();
                return true;

            }


            /*
            |--------------------------------------------------------------------------
            | Individual Checkbox Selection
            |--------------------------------------------------------------------------
            */

            $('.asset-checkbox').on('change', function () {

                const id = String(this.value);

                if (addedAssetIds.has(id)) {
                    this.checked = false;
                }

                updateCounts();

                $('#selectAllAssets').prop(

                    'checked',

                    $('.asset-checkbox').length > 0 &&
                    $('.asset-checkbox:not(:checked)').length === 0

                );

            });


            /*
            |--------------------------------------------------------------------------
            | Select All Assets
            |--------------------------------------------------------------------------
            */

            $('#selectAllAssets').on('change', function () {
                const checked = this.checked;
                $('.asset-checkbox').each(function () {
                    const id = String(this.value);
                    this.checked = checked && !addedAssetIds.has(id);

                });

                updateCounts();

            });


            /*
            |--------------------------------------------------------------------------
            | Add Selected Assets to Bulk Form
            |--------------------------------------------------------------------------
            */

            $('#addSelectedAssetsBtn').on('click', function () {

                const selected = $('.asset-checkbox:checked');

                if (selected.length === 0) {

                    Swal.fire({
                        icon: 'warning',
                        title: 'No Assets Selected',
                        text: 'Please select at least one asset.'
                    });

                    return;

                }

                let addedCount = 0;

                selected.each(function () {

                    const checkbox = $(this);

                    const asset = {

                        id: checkbox.val(),

                        tag_no: checkbox.attr('data-tag'),

                        asset_type_id: checkbox.attr('data-type-id'),

                        asset_type: checkbox.attr('data-type'),

                        current_model: checkbox.attr('data-model'),

                        current_serial: checkbox.attr('data-serial')

                    };

                    if (addAssetRow(asset)) {

                        addedCount++;

                        checkbox.prop('checked', false);

                    }

                });


                $('#selectAllAssets').prop('checked', false);

                updateCounts();


                if (addedCount > 0) {

                    Swal.fire({

                        icon: 'success',
                        title: 'Assets Added',
                        text: addedCount + ' asset(s) added to the replacement form.',
                        timer: 1500,
                        showConfirmButton: false

                    });

                    document.getElementById('bulkReplacementCard')
                        .scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'

                        });
                }

            });


            /*
            |--------------------------------------------------------------------------
            | Remove Individual Asset
            |--------------------------------------------------------------------------
            */

            $(document).on('click', '.remove-asset-btn', function () {

                const row = $(this).closest('tr');
                const assetId = String(row.attr('data-asset-id'));
                row.find('.old-model-select').select2('destroy');
                row.remove();
                addedAssetIds.delete(assetId);

                // Allow selecting the same asset again
                $('.asset-checkbox').filter(function () {
                    return String(this.value) === assetId;
                }).prop('checked', false);

                updateCounts();

            });


            /*
            |--------------------------------------------------------------------------
            | Remove All Assets
            |--------------------------------------------------------------------------
            */

            $('#clearAllAssetsBtn').on('click', function () {

                if (addedAssetIds.size === 0) {

                    return;

                }

                Swal.fire({

                    title: 'Remove All Assets?',
                    text: 'All assets added to the replacement form will be removed.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, Remove All',
                    cancelButtonText: 'Cancel',
                    confirmButtonColor: '#dc3545'

                }).then(function (result) {

                    if (result.isConfirmed) {

                        $('#bulkReplacementBody .old-model-select')
                            .select2('destroy');

                        $('#bulkReplacementBody .asset-entry-row').remove();

                        addedAssetIds.clear();

                        $('.asset-checkbox').prop('checked', false);

                        $('#selectAllAssets').prop('checked', false);

                        updateCounts();

                    }

                });

            });


            /*
            |--------------------------------------------------------------------------
            | Restore Previous Entries After Validation Failure
            |--------------------------------------------------------------------------
            */

            if (Array.isArray(retryRows) && retryRows.length > 0) {

                retryRows.forEach(function (previous) {
                    const asset = retryAssetData[previous.asset_inventory_id];
                    if (asset) {
                        addAssetRow(asset, previous);
                    }

                });

                // Scroll to restored form
                document.getElementById('bulkReplacementCard').scrollIntoView({      
                    behavior: 'smooth',
                    block: 'start'
                });

            }


            /*
            |--------------------------------------------------------------------------
            | Save All Replacements
            |--------------------------------------------------------------------------
            */

            $('#saveBulkReplacementBtn').on('click', function () {

                const form = document.getElementById('bulkReplacementForm');
                const count = $('#bulkReplacementBody tr.asset-entry-row').length;

                if (count === 0) {

                    Swal.fire({
                        icon: 'warning',
                        title: 'No Assets Added',
                        text: 'Please add at least one asset before saving.'
                    });

                    return;

                }


                // Check required fields
                if (!form.reportValidity()) {

                    return;

                }


                Swal.fire({

                    title: 'Confirm Bulk Replacement?',

                    html: `

                        You are about to save historical replacement
                        details for <strong>${count}</strong> asset(s).

                        <br><br>

                        Are you sure you want to continue?

                    `,

                    icon: 'question',

                    showCancelButton: true,

                    confirmButtonText: 'Yes, Save All',

                    cancelButtonText: 'Review Again',

                    confirmButtonColor: '#198754'

                }).then(function (result) {

                    if (result.isConfirmed) {

                        form.submit();

                    }

                });

            });


            /*
            |--------------------------------------------------------------------------
            | Success Message
            |--------------------------------------------------------------------------
            */

            @if(session('success'))

                Swal.fire({

                    icon: 'success',
                    title: 'Successfully Saved!',
                    text: @json(session('success')),
                    confirmButtonText: 'OK'

                });

            @endif


            /*
            |--------------------------------------------------------------------------
            | Validation Error Message
            |--------------------------------------------------------------------------
            */

            @if($errors->any())

                const errors = @json($errors->all());

                Swal.fire({

                    icon: 'error',
                    title: 'Validation Failed',
                    html: errors.map(function (error) {

                        return '<div class="text-start mb-1">• ' +
                            escapeHtml(error) +
                            '</div>';

                    }).join(''),

                    confirmButtonText: 'OK'

                });

            @endif


            /*
            |--------------------------------------------------------------------------
            | Initial Count
            |--------------------------------------------------------------------------
            */

            updateCounts();

        });

    </script>
@endpush
@endsection

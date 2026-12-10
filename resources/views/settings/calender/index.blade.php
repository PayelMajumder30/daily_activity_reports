@extends('layouts.app')

@section('title', 'Calender')

@section('content')

<meta name="csrf-token" content="{{ csrf_token() }}">

<div class="container-fluid py-4">
    <div class="row mb-4 align-items-center">
        <div class="col-md-8">
            <h2 class="fw-bold mb-1">
                <i class="bi bi-calendar-check me-2"></i>
                Weekend & Holiday Calendar
            </h2>
            <p class="text-muted mb-0">
                Configure office weekend days and holidays excluded from SLA calculations
            </p>
        </div>
        <div class="col-md-4 text-md-end">
            <span class="text-secondary fw-semibold">{{ now()->format('d M Y') }}</span>
        </div>
    </div>

    <div class="row g-4">
        {{-- Left Card: Weekly Weekend Configuration --}}
        <div class="col-lg-4">
            <div class="card shadow-sm h-100">
                <div class="card-header">
                    <h5 class="mb-0">Weekend Rules</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted small">
                        Select days of the week treated as weekends:
                    </p>

                    <form id="weekendRulesForm">
                        @foreach($weekendRules as $rule)
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input weekend-checkbox"
                                       type="checkbox"
                                       role="switch"
                                       id="day_{{ $rule->day_of_week }}"
                                       name="weekend_days[]"
                                       value="{{ $rule->day_of_week }}"
                                       {{ $rule->is_weekend ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold" for="day_{{ $rule->day_of_week }}">
                                    {{ $rule->day_name }}
                                </label>
                            </div>
                        @endforeach

                        <button type="submit" class="btn btn-primary w-100 mt-2" id="saveWeekendsBtn">
                            <i class="bi bi-check-circle me-1"></i> Save Weekend Rules
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Right Card: Add & Manage Holidays --}}
        <div class="col-lg-8">
            <div class="card shadow-sm mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Add Holiday</h5>
                </div>
                <div class="card-body">
                    <form id="addHolidayForm" class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label for="holiday_date" class="form-label fw-semibold">
                                Holiday Date <span class="text-danger">*</span>
                            </label>
                            <input type="date" id="holiday_date" name="holiday_date" class="form-control" required>
                        </div>

                        <div class="col-md-5">
                            <label for="holiday_title" class="form-label fw-semibold">
                                Holiday Title <span class="text-danger">*</span>
                            </label>
                            <input type="text" id="holiday_title" name="title" class="form-control"
                                   placeholder="e.g., Independence Day" required>
                        </div>

                        <div class="col-md-3">
                            <button type="submit" class="btn btn-success w-100" id="addHolidayBtn">
                                <i class="bi bi-plus-circle me-1"></i> Add Holiday
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Holiday List ({{ $year }})</h5>

                    <form method="GET" action="{{ route('calendar.index') }}" class="d-flex align-items-center gap-2">
                        <label for="filter_year" class="small text-muted mb-0">Year:</label>
                        <select name="year" id="filter_year" class="form-select form-select-sm" style="width: auto;"
                                onchange="this.form.submit()">
                            @foreach($years as $yr)
                                <option value="{{ $yr }}" {{ (int) $year === (int) $yr ? 'selected' : '' }}>
                                    {{ $yr }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                </div>

                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 60px;">#</th>
                                    <th>Date</th>
                                    <th>Day</th>
                                    <th>Holiday Title</th>
                                    <th style="width: 110px;">Status</th>
                                    <th style="width: 110px;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($holidays as $index => $holiday)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td><strong>{{ $holiday->holiday_date->format('d/m/Y') }}</strong></td>
                                        <td>{{ $holiday->holiday_date->format('l') }}</td>
                                        <td>{{ $holiday->title }}</td>
                                        <td>
                                            <div class="form-check form-switch mb-0">
                                                <input class="form-check-input toggle-holiday-switch"
                                                    type="checkbox"
                                                    role="switch"
                                                    style="cursor: pointer; transform: scale(1.25);"
                                                    data-id="{{ $holiday->id }}"
                                                    {{ $holiday->is_active ? 'checked' : '' }}>
                                            </div>
                                        </td>
                                        <td>
                                            <button type="button"
                                                    class="btn btn-warning btn-sm edit-holiday-btn"
                                                    data-id="{{ $holiday->id }}"
                                                    data-date="{{ $holiday->holiday_date->format('Y-m-d') }}"
                                                    data-title="{{ $holiday->title }}">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-3">
                                            No holidays configured for {{ $year }}.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="modal fade" id="editHolidayModal" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Update Holiday</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <form id="editHolidayForm">
                                    <div class="modal-body">
                                        <input type="hidden" id="edit_holiday_id">

                                        <div class="mb-3">
                                            <label for="edit_holiday_date" class="form-label fw-semibold">
                                                Holiday Date <span class="text-danger">*</span>
                                            </label>
                                            <input type="date" id="edit_holiday_date" class="form-control" required>
                                        </div>

                                        <div class="mb-3">
                                            <label for="edit_holiday_title" class="form-label fw-semibold">
                                                Holiday Title <span class="text-danger">*</span>
                                            </label>
                                            <input type="text" id="edit_holiday_title" class="form-control" required>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-primary" id="updateHolidayBtn">
                                            Save Changes
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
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

    const weekendsUrl        = "{{ route('calendar.weekendsUpdate') }}";
    const storeHolidayUrl    = "{{ route('calendar.holidayStore') }}";
    
    const updateHolidayUrl   = "{{ route('calendar.holidaysUpdate', ':id') }}";
    const toggleHolidayUrl   = "{{ route('calendar.holidaysToggle', ':id') }}";

    // Save Weekend Rules
    $('#weekendRulesForm').on('submit', function (e) {
        e.preventDefault();

        const selectedDays = $('.weekend-checkbox:checked').map(function () {
            return $(this).val();
        }).get();

        const btn = $('#saveWeekendsBtn');

        $.ajax({
            url: weekendsUrl,
            type: 'POST',
            data: { weekend_days: selectedDays },
            beforeSend: function () {
                btn.prop('disabled', true).text('Saving...');
            },
            success: function (res) {
                Swal.fire('Success', res.message || 'Weekend rules saved.', 'success');
            },
            error: function (xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Unable to save weekend rules.', 'error');
            },
            complete: function () {
                btn.prop('disabled', false).html('<i class="bi bi-check-circle me-1"></i> Save Weekend Rules');
            }
        });
    });

    // Add Holiday
    $('#addHolidayForm').on('submit', function (e) {
        e.preventDefault();

        const btn = $('#addHolidayBtn');

        $.ajax({
            url: storeHolidayUrl,
            type: 'POST',
            data: {
                holiday_date: $('#holiday_date').val(),
                title: $('#holiday_title').val().trim(),
                is_active: 1
            },
            beforeSend: function () {
                btn.prop('disabled', true).text('Adding...');
            },
            success: function (res) {
                Swal.fire('Success', res.message || 'Holiday added.', 'success').then(function () {
                    location.reload();
                });
            },
            error: function (xhr) {
                let msg = xhr.responseJSON?.message || 'Unable to add holiday.';
                if (xhr.responseJSON?.errors?.holiday_date) {
                    msg = xhr.responseJSON.errors.holiday_date[0];
                } else if (xhr.responseJSON?.errors?.title) {
                    msg = xhr.responseJSON.errors.title[0];
                }
                Swal.fire('Error', msg, 'error');
            },
            complete: function () {
                btn.prop('disabled', false).html('<i class="bi bi-plus-circle me-1"></i> Add Holiday');
            }
        });
    });

    // Toggle Holiday Active Status
    // $(document).on('click', '.toggle-holiday-btn', function () {
    //     const id = $(this).data('id');

    //     $.ajax({
    //         url: toggleHolidayUrl.replace(':id', id),
    //         type: 'PATCH',
    //         success: function (res) {
    //             Swal.fire('Success', res.message || 'Status updated.', 'success').then(function () {
    //                 location.reload();
    //             });
    //         },
    //         error: function (xhr) {
    //             Swal.fire('Error', xhr.responseJSON?.message || 'Unable to update status.', 'error');
    //         }
    //     });
    // });

    // 1. Toggle Active / Inactive via Switch
    $(document).on('change', '.toggle-holiday-switch', function () {
        const checkbox = $(this);
        const id = checkbox.data('id');
        const previousState = !checkbox.is(':checked');

        $.ajax({
            url: toggleHolidayUrl.replace(':id', id),
            type: 'PATCH',
            success: function (res) {
                Swal.fire({
                    icon: 'success',
                    title: 'Updated',
                    text: res.message || 'Holiday status updated.',
                    timer: 1200,
                    showConfirmButton: false
                });
            },
            error: function (xhr) {
                checkbox.prop('checked', previousState); // Revert switch if request fails
                Swal.fire('Error', xhr.responseJSON?.message || 'Unable to update status.', 'error');
            }
        });
    });

    // 2. Open Edit Holiday Modal
    $(document).on('click', '.edit-holiday-btn', function () {
        $('#edit_holiday_id').val($(this).data('id'));
        $('#edit_holiday_date').val($(this).data('date'));
        $('#edit_holiday_title').val($(this).data('title'));

        new bootstrap.Modal(document.getElementById('editHolidayModal')).show();
    });

    // 3. Submit Updated Holiday
    $('#editHolidayForm').on('submit', function (e) {
        e.preventDefault();

        const id = $('#edit_holiday_id').val();
        const btn = $('#updateHolidayBtn');

        $.ajax({
            url: updateHolidayUrl.replace(':id', id),
            type: 'PUT',
            data: {
                holiday_date: $('#edit_holiday_date').val(),
                title: $('#edit_holiday_title').val().trim()
            },
            beforeSend: function () {
                btn.prop('disabled', true).text('Saving...');
            },
            success: function (res) {
                $('#editHolidayModal').modal('hide');
                Swal.fire('Success', res.message || 'Holiday updated.', 'success').then(function () {
                    location.reload();
                });
            },
            error: function (xhr) {
                let msg = xhr.responseJSON?.message || 'Unable to update holiday.';
                if (xhr.responseJSON?.errors?.holiday_date) {
                    msg = xhr.responseJSON.errors.holiday_date[0];
                } else if (xhr.responseJSON?.errors?.title) {
                    msg = xhr.responseJSON.errors.title[0];
                }
                Swal.fire('Error', msg, 'error');
            },
            complete: function () {
                btn.prop('disabled', false).text('Save Changes');
            }
        });
    });

   
});
</script>
@endpush

@endsection
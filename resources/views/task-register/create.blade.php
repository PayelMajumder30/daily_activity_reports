@extends('layouts.app')

@section('title', 'Task Register')

@section('content')

<div class="container-fluid py-4">

 {{-- Page Header --}}
    <div class="row mb-4">

        <div class="col-md-8">

            <h2 class="fw-bold">
                <i class="bi bi-exclamation-triangle me-2"></i>
                Register new task
            </h2>

            <p class="text-muted">
                Register new task
            </p>

        </div>

        <div class="col-md-4 text-end">
            <h6 class="text-secondary">
                {{ now()->format('d M Y') }}
            </h6>
        </div>

    </div>

    <div class="card shadow border-0">

        <div class="card-header">
            <h5 class="mb-0">
                <i class="bi bi-clipboard-plus"></i>
                Generate New Task
            </h5>
        </div>

        <div class="card-body">

            <form id="taskForm"
                  action="{{ route('task-register.store') }}"
                  method="POST"
                  novalidate>

                @csrf

                {{-- Priority --}}
                <div class="row mb-3">

                    <div class="col-md-12">

                        <label class="form-label">
                            Priority <span class="text-danger">*</span>
                        </label>

                        <div class="d-flex flex-wrap gap-2" id="priorityButtons">

                            <button type="button"
                                class="btn btn-outline-danger priority-btn"
                                data-priority="Critical">
                                Critical
                            </button>

                            <button type="button"
                                class="btn btn-outline-warning priority-btn"
                                data-priority="High">
                                High
                            </button>

                            <button type="button"
                                class="btn btn-outline-primary priority-btn active"
                                data-priority="Medium">
                                Medium
                            </button>

                            <button type="button"
                                class="btn btn-outline-success priority-btn"
                                data-priority="Low">
                                Low
                            </button>

                        </div>

                        <input type="hidden"
                            name="priority_status"
                            id="priority_status"
                            value="Medium">

                        <small class="text-muted">
                            Select the priority level for this task.
                        </small>

                        <small class="text-danger d-block" id="priorityError"></small>

                    </div>

                </div>

                <div class="row">

                    {{-- Select Engineer --}}
                    <div class="col-md-6 mb-3">

                        <label class="form-label">
                            Select Engineer <span class="text-danger">*</span>
                        </label>

                        <select name="support_user_id"
                                id="support_user_id"
                                class="form-select"
                                required>

                            <option value="">Select Engineer</option>

                            @foreach($engineers as $engineer)

                                <option value="{{ $engineer->id }}"
                                    {{ old('support_user_id') == $engineer->id ? 'selected' : '' }}>

                                    {{ $engineer->name }}

                                </option>

                            @endforeach

                        </select>

                        <small class="text-danger" id="engineerError"></small>

                    </div>

                    {{-- Category --}}
                    <div class="col-md-6 mb-3">

                        <label class="form-label">
                            Task Category <span class="text-danger">*</span>
                        </label>

                        <select name="category_id"
                                id="category_id"
                                class="form-select"
                                required>

                            <option value="">Select Task Category</option>

                            @foreach($categories->where('title', '!=', 'Others') as $category)

                                <option value="{{ $category->id }}"
                                    {{ old('category_id') == $category->id ? 'selected' : '' }}>

                                    {{ $category->title }}

                                </option>

                            @endforeach

                            @foreach($categories->where('title', 'Others') as $category)

                                <option value="{{ $category->id }}"
                                    {{ old('category_id') == $category->id ? 'selected' : '' }}>

                                    {{ $category->title }}

                                </option>

                            @endforeach

                        </select>

                        <small class="text-danger" id="categoryError"></small>

                    </div>

                    {{-- Task Details --}}
                    <div class="col-md-12 mb-3">

                        <label class="form-label">
                            Task Details <span class="text-danger">*</span>
                        </label>

                        <textarea name="remarks"
                                  id="remarks"
                                  class="form-control"
                                  rows="5"
                                  required>{{ old('remarks') }}</textarea>

                        <small class="text-danger" id="remarksError"></small>

                    </div>

                </div>

                <div class="text-end">

                    <a href="{{ route('task-register.index') }}"
                       class="btn btn-secondary">
                        Cancel
                    </a>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i>
                        Generate Task
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

@push('scripts')

<script>

    $(document).on('click', '.priority-btn', function () {

        let priority = $(this).data('priority');

        $('#priority_status').val(priority);

        $('.priority-btn')
            .removeClass('active');

        $(this).addClass('active');

    });

    let engineers = @json($engineers->map(fn($e) => [
        'id' => $e->id,
        'name' => $e->name
    ])->values());

    let select = $('<select>', {
        id: 'swalEngineer',
        class: 'form-select'
    });

    select.append(
        $('<option>', { value: '', text: 'Select Engineer' })
    );

    engineers.forEach(function (engineer) {
        select.append(
            $('<option>', {
                value: engineer.id,
                text: engineer.name
            })
        );
    });

   
</script>
@endpush

@endsection

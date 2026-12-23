@extends('layouts.app')

@section('title', 'User Configuration')

@section('content')

<div class="container-fluid py-4">

    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="fw-bold">
                <i class="bi bi-people"></i>
                Total Users
            </h2>
            <p class="text-muted">
                View all registered users, create new accounts, edit user details, and manage user roles from a single interface.
            </p>
        </div>

        <div class="col-md-4 text-end">
            <h6 class="text-secondary">
                {{ now()->format('d M Y') }}
            </h6>
        </div>
    </div>


    {{-- Search Card --}}
    <div class="card shadow border-0 mb-4">

        <div class="card-header d-flex justify-content-between align-items-center">

            <h5 class="mb-0">
                <i class="bi bi-search"></i>
                Search Users
            </h5>

            <a href="{{ route('user-configuration.create') }}" class="btn btn-primary btn-sm">     
                <i class="bi bi-plus-circle"></i>
                Add User
            </a>

        </div>

        <div class="card-body">

            <form method="GET" action="{{ route('user-configuration.index') }}">

                <div class="row">

                    {{-- Name --}}
                    <div class="col-md-3">
                        <label class="form-label">Name</label>
                        <input type="text" name="name" class="form-control" value="{{ request('name') }}" placeholder="Search Name">   
                    </div>

                    {{-- User Name --}}
                    <div class="col-md-3">
                        <label class="form-label">User Name</label>
                        <input type="text" name="user_name" class="form-control" value="{{ request('user_name') }}" placeholder="Search User Name">  
                    </div>

                    {{-- Email --}}
                    <div class="col-md-3">
                        <label class="form-label">Email</label>
                        <input type="text" name="email" class="form-control" value="{{ request('email') }}" placeholder="Search Email">    
                    </div>

                    <div class="mt-3">

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-search"></i>
                            Search
                        </button>

                        <a href="{{ route('user-configuration.index') }}" class="btn btn-secondary">            
                            Reset
                        </a>

                    </div>
                </div>
            </form>

        </div>

    </div>

    {{-- User Details Table Card --}}
    <div class="card shadow border-0">

        <div class="card-header d-flex justify-content-between align-items-center">

            <h5 class="mb-0">
                User Details
            </h5>

        </div>

        <div class="card-body">

                <table class="table table-bordered table-hover">

                    <thead class="table-dark">
                        <tr>
                            <th width="70">SL</th>
                            <th>Name</th>
                            <th>User Name</th>
                            <th>Email</th>
                            <th>Region</th>
                            <th>Airport/Station</th>
                            <th width="150">Role</th>
                            <th>Status</th>
                            <th width="140" class="text-center">Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($users as $user)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ ucwords($user->name) }}</td>
                                <td>{{ $user->user_name }}</td>
                                <td>{{ $user->email }}</td>
                                <td>{{ $user->location ? ucwords($user->location->name): 'N/A' }}</td> 
                                <td>{{ $user->station ? ucwords($user->station->station_name): 'N/A' }}</td>  
                                <td>
                                    @if($user->role == 0)
                                        Management
                                    @elseif($user->role == 1)
                                    Call Coordinator
                                    @else
                                        Engineer
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input user-status" type="checkbox"                                       
                                            data-id="{{ encryptId($user->id) }}" {{ $user->status ? 'checked' : '' }}>                                       
                                    </div>
                                </td>

                                <td class="text-center">

                                    <a href="{{ route('user-configuration.edit', encryptId($user->id)) }}"
                                    class="btn btn-warning btn-sm" title="Edit">                               
                                        <i class="bi bi-pencil-square"></i>
                                    </a>

                                    <!-- <form action="{{ route('user-configuration.destroy', encryptId($user->id)) }}"  method="POST" class="delete-form d-inline" style="display:inline">
                                    
                                        @csrf
                                        @method('DELETE')

                                        <button class="btn btn-danger btn-sm" title="Delete">         
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form> -->
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="5" class="text-center text-muted">
                                    No Users Found
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

    </div>
   
</div>

@push('scripts')
    @if(session('success'))
    <script>
        Swal.fire({
            icon: 'success',
            title: 'Success',
            text: "{{ session('success') }}",
            timer: 2000,
            showConfirmButton: false
        });

             // delete user confirmation
        $(document).on('submit', '.delete-form', function(e) {
            e.preventDefault();

            let form = this;
            Swal.fire({
                title: 'Are you sure?',
                text: 'You want to delete this user.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, Delete',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if(result.isConfirmed) {
                    form.submit();
                }
            });
        });
    </script>
    @endif
  
    <script>
        $(document).on('change', '.user-status', function () {
            let checkbox = $(this);
            $.ajax({

                url: "{{ route('user-configuration.changeStatus', ':id') }}"
                        .replace(':id', checkbox.data('id')),

                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}"
                },

                success: function (res) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Updated',
                        text: res.status
                                ? 'User Activated'
                                : 'User Deactivated',
                        timer: 1200,
                        showConfirmButton: false
                    });

                },

                error: function () {
                    checkbox.prop('checked', !checkbox.prop('checked'));

                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Unable to update status.'
                    });

                }

            });

        });
    </script>
@endpush
@endsection
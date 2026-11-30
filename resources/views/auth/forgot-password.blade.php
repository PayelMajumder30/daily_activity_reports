
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Forgot Password - ITMIS</title>

     <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap-icons.min.css') }}">

</head>

<body>

<div class="container">
    <div class="row justify-content-center align-items-center vh-100">

        <div class="col-md-4">

            <div class="card shadow">

                <div class="card-header text-center bg-primary text-white">
                    <h4>IT Management Information System</h4>
                    <h6>Forgot Password</h6>
                </div>

                <div class="card-body">

                    <p class="text-muted">
                        Enter your username and old password to verify
                        your account and create a new password.
                    </p>

                    <form method="POST" action="{{ route('password.change') }}">
                        @csrf

                        <!-- Username -->
                        <div class="mb-3">
                            <label class="form-label">User Name</label>

                            <input type="text"
                                name="user_name"
                                class="form-control @error('user_name') is-invalid @enderror"
                                value="{{ old('user_name') }}"
                                required autofocus>

                            @error('user_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Old Password -->
                        <div class="mb-3">
                            <label class="form-label">Old Password</label>

                            <div class="input-group"> 
                                <input type="password" name="old_password" id="oldPassword" class="form-control @error('old_password') is-invalid @enderror" required>       

                                <button class="btn btn-outline-secondary" type="button" onclick="togglePasswordVisibility('oldPassword', 'oldPasswordIcon')">
                                    <i class="bi bi-eye" id="oldPasswordIcon"></i>
                                </button>
                            </div>

                            @error('old_password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- New Password -->
                        <div class="mb-3">
                            <label class="form-label">New Password</label>

                            <div class="input-group">
                                <input type="password" name="new_password" id="newPassword" maxlength="8" class="form-control @error('new_password') is-invalid @enderror" required>
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePasswordVisibility('newPassword', 'newPasswordIcon')">                                                                           
                                    <i class="bi bi-eye" id="newPasswordIcon"></i>
                                </button>
                            </div>

                            @error('new_password')
                                <div class="text-danger mt-1">
                                    {{ $message }}
                                </div>
                            @enderror

                            <small class="text-muted">Password must be exactly 8 characters.</small>
                        </div>

                        <!-- Confirm New Password -->
                        <div class="mb-3">
                            <label class="form-label">Confirm New Password</label>

                            <div class="input-group">
                                <input type="password" name="new_password_confirmation" id="confirmPassword" maxlength="8" class="form-control @error('new_password') is-invalid @enderror" required>
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePasswordVisibility('confirmPassword', 'confirmPasswordIcon')">
                                                          
                                    <i class="bi bi-eye" id="confirmPasswordIcon"></i>
                                </button>
                            </div>

                            @error('new_password')
                                <div class="text-danger mt-1">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            Update Password
                        </button>

                    </form>

                    <div class="text-center mt-3">
                        <a href="{{ route('login') }}" class="text-decoration-none">
                            Back to Login
                        </a>
                    </div>

                </div>

            </div>

        </div>

    </div>
</div>


<script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>
<script>
    function togglePasswordVisibility(inputId, iconId) {

        let passwordInput = document.getElementById(inputId);
        let icon = document.getElementById(iconId);

        if (passwordInput.type === 'password') {

            passwordInput.type = 'text';

            icon.classList.remove('bi-eye');
            icon.classList.add('bi-eye-slash');

        } else {

            passwordInput.type = 'password';

            icon.classList.remove('bi-eye-slash');
            icon.classList.add('bi-eye');

        }
    }
</script>
</body>
</html>


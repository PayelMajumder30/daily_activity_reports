<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - ITMIS</title>
    <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet">
    <!-- Ensure Bootstrap Icons is included for the input icons -->
    <link href="{{ asset('assets/css/bootstrap-icons.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/custom.css') }}" rel="stylesheet">
</head>

<body class="login-page">

    <div class="login-wrapper">
        <div class="login-card">
                <!-- Airports Authority of India Logo -->
    <div class="text-center mb-3">
        <img src="{{ asset('assets/images/logo.png') }}" 
             alt="Airports Authority of India Logo" 
             class="img-fluid" 
             style="max-height: 85px; width: auto;">
    </div>
            <div class="text-center mb-4">
                <h4 class="fw-bold text-white mb-1">IT Management Information System</h4>
                <p class="text-white-50 small mb-0"></p>
                <p class="text-white-50 small">Airports Authority of India</p>
            </div>

            @if(session('status'))
                <div class="alert alert-success py-2 small">
                    {{ session('status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf

                <!-- Username -->
                <div class="mb-3 position-relative">
                    <input type="text" name="user_name" class="form-control glass-input @error('user_name') is-invalid @enderror"     
                        placeholder="Username" value="{{ old('user_name') }}" required autofocus> 

                    <i class="bi bi-person-fill input-icon"></i>
                    @error('user_name')
                        <div class="invalid-feedback d-block text-warning small">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Password -->
                <div class="mb-3">
                    <div class="input-group">
                        <input type="password" name="password" id="password" class="form-control glass-input-group @error('password') is-invalid @enderror" placeholder="Password" required> 
                        <button type="button" id="togglePasswordBtn" class="btn btn-glass-toggle" onclick="togglePasswordVisibility()">
                            Show
                        </button>
                    </div>
                    @error('password')
                        <div class="invalid-feedback d-block text-warning small">{{ $message }}</div>
                    @enderror
                </div>


                @error('name')
                    <div class="text-warning small mb-3 text-center">{{ $message }}</div>
                @enderror

                <!-- Remember Me & Reset Password -->
                <div class="d-flex justify-content-between align-items-center mb-4 px-1">
                   
                    <a href="{{ route('password.request') }}" class="text-white text-decoration-none small hover-underline">
                        Reset Password?
                    </a>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="btn btn-glass-submit w-100 fw-semibold">
                    Login
                </button>

            </form>

        </div>
    </div>

    <script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>
    <script>
        function togglePasswordVisibility() {
            const input = document.getElementById('password');
            const btn = document.getElementById('togglePasswordBtn');

            if (input.type === 'password') {
                input.type = 'text';
                btn.textContent = 'Hide';
            } else {
                input.type = 'password';
                btn.textContent = 'Show';
            }
        }
        document.getElementById('togglePassword').addEventListener('click', function () {
            const passwordInput = document.getElementById('password');
            const icon = document.getElementById('toggleIcon');

            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        });
    </script>

</body>
</html>
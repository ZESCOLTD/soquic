<x-layouts.auth>
    <div>
        <h3 class="fw-bold mb-1">Welcome back</h3>
        <p class="text-muted small mb-4">Sign in to manage your loans and contributions.</p>

        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger small">
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <div class="mb-3">
                <label for="email" class="form-label fw-semibold small">Email</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-envelope text-muted"></i></span>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="form-control" placeholder="you@example.com">
                </div>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label fw-semibold small">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-lock text-muted"></i></span>
                    <input id="password" type="password" name="password" required autocomplete="current-password" class="form-control" placeholder="••••••••">
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember_me">
                    <label class="form-check-label small" for="remember_me">Remember me</label>
                </div>
                @if (Route::has('password.request'))
                    <a class="small text-decoration-none" href="{{ route('password.request') }}">Forgot password?</a>
                @endif
            </div>

            <div class="d-grid mb-3">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Sign in
                </button>
            </div>

            <div class="text-center small text-muted mb-3">
                New here? <a class="text-decoration-none fw-semibold" href="{{ route('register') }}">Create an account</a>
            </div>

            <div class="demo-creds">
                <strong class="d-block mb-1"><i class="bi bi-info-circle me-1"></i> Demo credentials</strong>
                <div><code>admin@example.com</code> / <code>password</code> — Fund Admin</div>
                <div><code>receiver@example.com</code> / <code>password</code> — Employee</div>
            </div>
        </form>
    </div>
</x-layouts.auth>

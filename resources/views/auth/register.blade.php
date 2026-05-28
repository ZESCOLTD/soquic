<x-layouts.auth>
    @php($phris = config('auth.phris.enabled'))
    <div>
        <h3 class="fw-bold mb-1">Create account</h3>
        <p class="text-muted small mb-4">
            @if ($phris)
                Register with your company employee number. We'll pull your details from PHRIS.
            @else
                Register to start contributing and applying for loans.
            @endif
        </p>

        @if ($errors->any())
            <div class="alert alert-danger small">
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('register') }}">
            @csrf

            @if ($phris)
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Employee number</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-person-badge text-muted"></i></span>
                        <input type="text" name="employee_no" value="{{ old('employee_no') }}" required autofocus class="form-control" placeholder="e.g. 70123">
                    </div>
                    <div class="form-text small">Your name and company email will be pulled automatically.</div>
                </div>
            @else
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Full name</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-person text-muted"></i></span>
                        <input type="text" name="name" value="{{ old('name') }}" required autofocus class="form-control" placeholder="Your name">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Email</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-envelope text-muted"></i></span>
                        <input type="email" name="email" value="{{ old('email') }}" required class="form-control" placeholder="you@example.com">
                    </div>
                </div>
            @endif

            <div class="row g-2">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold small">Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-lock text-muted"></i></span>
                        <input type="password" name="password" required class="form-control" placeholder="••••••••">
                    </div>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold small">Confirm</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-lock-fill text-muted"></i></span>
                        <input type="password" name="password_confirmation" required class="form-control" placeholder="••••••••">
                    </div>
                </div>
            </div>

            <div class="d-grid mt-2 mb-3">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-person-plus-fill me-1"></i> Create Account
                </button>
            </div>

            <div class="text-center small text-muted">
                Already have an account? <a class="text-decoration-none fw-semibold" href="{{ route('login') }}">Sign in</a>
            </div>
        </form>
    </div>
</x-layouts.auth>

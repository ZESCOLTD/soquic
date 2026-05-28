<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Staff Loan Portal') }} · Sign in</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, #1e1b4b 0%, #312e81 50%, #06b6d4 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .auth-wrap { width: 100%; max-width: 980px; }
        .auth-card { background:#fff; border-radius: 20px; overflow:hidden; box-shadow: 0 25px 50px -12px rgba(0,0,0,.35); display: grid; grid-template-columns: 1fr 1fr; min-height: 540px; }
        .auth-side { background: linear-gradient(135deg, #4f46e5, #06b6d4); color:#fff; padding: 3rem; display:flex; flex-direction:column; justify-content:space-between; }
        .auth-side .logo { width:54px; height:54px; border-radius:14px; background: rgba(255,255,255,.18); display:flex; align-items:center; justify-content:center; font-weight:700; font-size:1.3rem; }
        .auth-side h1 { font-weight:700; letter-spacing:-.02em; }
        .auth-feature { display:flex; gap:.75rem; align-items:flex-start; margin-bottom:1rem; }
        .auth-feature i { font-size:1.2rem; color:rgba(255,255,255,.9); margin-top:.15rem; }
        .auth-form { padding: 3rem; display:flex; flex-direction:column; justify-content:center; }
        .form-control { border-radius:10px; padding:.7rem .9rem; }
        .form-control:focus { border-color:#4f46e5; box-shadow: 0 0 0 .2rem rgba(79,70,229,.15); }
        .btn-primary { background:#4f46e5; border-color:#4f46e5; border-radius:10px; padding:.7rem; font-weight:600; }
        .btn-primary:hover { background:#3730a3; border-color:#3730a3; }
        .demo-creds { background:#f3f4f6; border-radius:10px; padding:.75rem 1rem; font-size:.82rem; }
        @media (max-width: 767.98px) {
            .auth-card { grid-template-columns: 1fr; }
            .auth-side { padding: 2rem; }
            .auth-form { padding: 2rem; }
        }
    </style>

    @livewireStyles
</head>

<body>

    <div class="auth-wrap">
        <div class="auth-card">
            <div class="auth-side">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-4">
                        <div class="logo">SLP</div>
                        <div>
                            <h5 class="mb-0">Staff Loan Portal</h5>
                            <small class="opacity-75">Loan Management</small>
                        </div>
                    </div>
                    <h1 class="mb-3">Employee Revolving Loan Fund</h1>
                    <p class="opacity-75">Borrow from your colleagues, earn from the pool, and build a stronger financial team.</p>
                </div>
                <div>
                    <div class="auth-feature"><i class="bi bi-piggy-bank-fill"></i><div><strong class="d-block">Save together</strong><small class="opacity-75">Monthly or voluntary contributions feed the fund.</small></div></div>
                    <div class="auth-feature"><i class="bi bi-graph-up-arrow"></i><div><strong class="d-block">Borrow up to 3×</strong><small class="opacity-75">Your savings unlock loans at low interest.</small></div></div>
                    <div class="auth-feature"><i class="bi bi-shield-check"></i><div><strong class="d-block">Transparent</strong><small class="opacity-75">Every disbursement and repayment is tracked.</small></div></div>
                </div>
            </div>
            <div class="auth-form">
                {{ $slot }}
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    @livewireScripts
</body>

</html>

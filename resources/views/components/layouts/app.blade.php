<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Staff Loan Portal') }} · Loan Management</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --sq-primary: #4f46e5;
            --sq-primary-dark: #3730a3;
            --sq-accent: #06b6d4;
            --sq-surface: #f7f8fb;
            --sq-sidebar-from: #1e1b4b;
            --sq-sidebar-to: #312e81;
        }
        html, body { height: 100%; }
        body {
            font-family: 'Inter', system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            background: var(--sq-surface);
            color: #1f2937;
        }
        .sq-shell { display: flex; min-height: 100vh; }
        .sq-sidebar {
            width: 260px;
            background: linear-gradient(180deg, var(--sq-sidebar-from), var(--sq-sidebar-to));
            color: #e5e7eb;
            padding: 1.25rem 1rem;
            display: flex;
            flex-direction: column;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
        }
        .sq-brand { display:flex; align-items:center; gap:.6rem; color:#fff; text-decoration:none; margin-bottom:1.25rem; }
        .sq-brand .logo { width:38px; height:38px; border-radius:10px; background: linear-gradient(135deg, var(--sq-primary), var(--sq-accent)); display:flex; align-items:center; justify-content:center; font-weight:700; color:#fff; box-shadow: 0 6px 20px rgba(79,70,229,.4); }
        .sq-brand h5 { margin:0; font-weight:700; letter-spacing:-.02em; }
        .sq-brand small { color: rgba(255,255,255,.6); font-size:.7rem; text-transform:uppercase; letter-spacing:.1em; }

        .sq-user-card { background: rgba(255,255,255,.06); border: 1px solid rgba(255,255,255,.08); border-radius: 12px; padding: .75rem; margin-bottom: 1rem; }
        .sq-user-card .avatar { width:36px; height:36px; border-radius:50%; background: linear-gradient(135deg,#06b6d4,#4f46e5); color:#fff; display:flex; align-items:center; justify-content:center; font-weight:600; }

        .sq-nav-section { color: rgba(255,255,255,.4); font-size:.7rem; text-transform:uppercase; letter-spacing:.12em; padding:.5rem .5rem .25rem; }
        .sq-nav .nav-link { color: rgba(255,255,255,.75); border-radius: 10px; padding:.55rem .75rem; display:flex; align-items:center; gap:.6rem; margin-bottom:.15rem; font-weight:500; font-size:.92rem; transition: all .15s ease; }
        .sq-nav .nav-link i { width:18px; text-align:center; font-size:1rem; }
        .sq-nav .nav-link:hover { background: rgba(255,255,255,.08); color:#fff; }
        .sq-nav .nav-link.active { background: rgba(255,255,255,.14); color:#fff; box-shadow: inset 3px 0 0 var(--sq-accent); }
        .sq-nav .nav-link.active.admin { box-shadow: inset 3px 0 0 #f87171; }
        .sq-nav .badge { margin-left:auto; }

        .sq-main { flex:1; min-width:0; display:flex; flex-direction:column; }
        .sq-topbar { background:#fff; border-bottom:1px solid #e5e7eb; padding:.85rem 1.5rem; display:flex; align-items:center; gap:1rem; }
        .sq-topbar .crumbs { color:#6b7280; font-size:.85rem; }
        .sq-topbar .crumbs a { color:#6b7280; text-decoration:none; }
        .sq-topbar .crumbs a:hover { color: var(--sq-primary); }
        .sq-content { padding: 1.5rem; }

        .card { border:none; border-radius: 14px; box-shadow: 0 1px 3px rgba(16,24,40,.06), 0 1px 2px rgba(16,24,40,.04); }
        .card:hover { box-shadow: 0 4px 12px rgba(16,24,40,.08); }
        .card-header { background:#fff; border-bottom:1px solid #f3f4f6; font-weight:600; padding: .9rem 1.1rem; }

        .stat-card { border-radius: 14px; padding: 1.1rem; color:#fff; position:relative; overflow:hidden; }
        .stat-card .icon { position:absolute; right:-10px; bottom:-10px; font-size:5rem; opacity:.15; }
        .stat-card .label { text-transform:uppercase; font-size:.72rem; letter-spacing:.08em; opacity:.85; font-weight:600; }
        .stat-card .value { font-size:1.75rem; font-weight:700; margin:.2rem 0; letter-spacing:-.02em; }
        .stat-card .foot { font-size:.78rem; opacity:.85; }
        .stat-primary { background: linear-gradient(135deg,#4f46e5,#7c3aed); }
        .stat-success { background: linear-gradient(135deg,#059669,#10b981); }
        .stat-warning { background: linear-gradient(135deg,#d97706,#f59e0b); color:#fff; }
        .stat-info    { background: linear-gradient(135deg,#0891b2,#06b6d4); }
        .stat-dark    { background: linear-gradient(135deg,#1f2937,#374151); }
        .stat-danger  { background: linear-gradient(135deg,#b91c1c,#ef4444); }

        .status-pill { font-size:.7rem; font-weight:600; text-transform:uppercase; letter-spacing:.06em; padding:.3rem .55rem; border-radius:999px; }
        .status-pending   { background:#fef3c7; color:#92400e; }
        .status-approved  { background:#dbeafe; color:#1e40af; }
        .status-disbursed,
        .status-active    { background:#d1fae5; color:#065f46; }
        .status-closed    { background:#e5e7eb; color:#374151; }
        .status-rejected,
        .status-defaulted { background:#fee2e2; color:#991b1b; }
        .status-paid      { background:#d1fae5; color:#065f46; }
        .status-partial,
        .status-late      { background:#fee2e2; color:#991b1b; }

        .progress { background:#f1f5f9; border-radius:999px; height:.55rem; }
        .progress-bar { background: linear-gradient(90deg, var(--sq-primary), var(--sq-accent)); border-radius:999px; }

        .form-control, .form-select { border-radius:10px; border-color:#e5e7eb; padding:.55rem .8rem; }
        .form-control:focus, .form-select:focus { border-color: var(--sq-primary); box-shadow: 0 0 0 .2rem rgba(79,70,229,.15); }
        .btn { border-radius:10px; font-weight:500; padding:.5rem 1rem; }
        .btn-primary { background: var(--sq-primary); border-color: var(--sq-primary); }
        .btn-primary:hover, .btn-primary:focus { background: var(--sq-primary-dark); border-color: var(--sq-primary-dark); }

        .table { margin-bottom:0; }
        .table thead th { background:#f9fafb; color:#6b7280; font-weight:600; font-size:.78rem; text-transform:uppercase; letter-spacing:.05em; border-bottom: 1px solid #e5e7eb; }
        .table tbody td { vertical-align: middle; }

        .help-tip { border:none; border-radius:12px; background: linear-gradient(135deg,#eef2ff,#f5f3ff); color:#312e81; padding:1rem 1.15rem; }
        .help-tip.alert-warning { background: linear-gradient(135deg,#fffbeb,#fef3c7); color:#92400e; }
        .help-tip.alert-success { background: linear-gradient(135deg,#ecfdf5,#d1fae5); color:#065f46; }
        .help-tip.alert-danger { background: linear-gradient(135deg,#fef2f2,#fee2e2); color:#991b1b; }
        .help-tip .bi { font-size:1.4rem; }

        .empty-state { padding:2.5rem 1rem; text-align:center; color:#6b7280; }
        .empty-state .bi { font-size:2.5rem; color:#cbd5e1; display:block; margin-bottom:.5rem; }

        .toast-region { position: fixed; top: 1rem; right: 1rem; z-index: 1080; }

        @media (max-width: 991.98px) {
            .sq-sidebar { display:none; }
            .sq-shell { display:block; }
        }
    </style>

    @livewireStyles
</head>

<body>

    @php
        $u = auth()->user();
        $navItems = [
            ['route' => 'loans.dashboard', 'label' => 'Dashboard', 'icon' => 'bi-grid-1x2-fill', 'tour' => 'nav-dashboard'],
            ['route' => 'loans.contribute', 'label' => 'Contribute', 'icon' => 'bi-piggy-bank-fill', 'tour' => 'nav-contribute'],
            ['route' => 'loans.apply', 'label' => 'Apply for Loan', 'icon' => 'bi-file-earmark-plus', 'tour' => 'nav-apply'],
            ['route' => 'loans.buyout', 'label' => 'Buy Out Bank Loan', 'icon' => 'bi-bank2', 'tour' => 'nav-buyout'],
            ['route' => 'loans.my', 'label' => 'My Loans', 'icon' => 'bi-wallet2', 'tour' => 'nav-my'],
            ['route' => 'loans.repay', 'label' => 'Repay', 'icon' => 'bi-cash-coin', 'tour' => 'nav-repay'],
        ];
        $adminItems = [
            ['route' => 'loans.admin.fund', 'label' => 'Fund Overview', 'icon' => 'bi-bank2'],
            ['route' => 'loans.admin.applications', 'label' => 'Applications', 'icon' => 'bi-inbox-fill'],
            ['route' => 'loans.admin.all', 'label' => 'All Loans', 'icon' => 'bi-list-ul'],
        ];
    @endphp

    <div class="sq-shell">

        @auth
        <!-- Desktop Sidebar -->
        <aside class="sq-sidebar">
            <a href="{{ url('/') }}" class="sq-brand">
                <span class="logo">SLP</span>
                <span>
                    <h5>Staff Loan Portal</h5>
                    <small>Loan Mgmt</small>
                </span>
            </a>

            @php($me = auth()->user())
            <div class="sq-user-card d-flex align-items-center gap-2">
                <div class="avatar">{{ strtoupper(substr($me->name, 0, 1)) }}</div>
                <div class="flex-grow-1" style="min-width:0;">
                    <div class="text-white text-truncate" style="font-size:.9rem; font-weight:600;">{{ $me->name }}</div>
                    <div class="text-white-50" style="font-size:.72rem;">
                        {{ $me->employee_no ?? 'No employee no.' }}
                        @if ($me->isAdmin()) · <span class="text-warning">Admin</span> @endif
                    </div>
                </div>
            </div>

            <ul class="nav flex-column sq-nav mb-auto">
                @foreach ($navItems as $item)
                    <li class="nav-item">
                        <a href="{{ route($item['route']) }}"
                           @if(!empty($item['tour'])) data-tour="{{ $item['tour'] }}" @endif
                           class="nav-link {{ request()->routeIs($item['route']) || ($item['route']==='loans.dashboard' && request()->routeIs('home')) ? 'active' : '' }}">
                            <i class="bi {{ $item['icon'] }}"></i> {{ $item['label'] }}
                        </a>
                    </li>
                @endforeach

                @if (auth()->user()->isAdmin())
                    <li class="sq-nav-section mt-3">Administration</li>
                    @foreach ($adminItems as $item)
                        <li class="nav-item">
                            <a href="{{ route($item['route']) }}"
                               class="nav-link admin {{ request()->routeIs($item['route']) ? 'active admin' : '' }}">
                                <i class="bi {{ $item['icon'] }}"></i> {{ $item['label'] }}
                            </a>
                        </li>
                    @endforeach
                @endif

                <li class="sq-nav-section mt-3">Account</li>
                <li class="nav-item">
                    <a href="{{ route('profile') }}"
                       class="nav-link {{ request()->routeIs('profile') ? 'active' : '' }}">
                        <i class="bi bi-person-circle"></i> Profile
                    </a>
                </li>
            </ul>

            <form method="POST" action="{{ route('logout') }}" class="mt-3">
                @csrf
                <button class="btn btn-sm w-100 text-white" style="background: rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15);" type="submit">
                    <i class="bi bi-box-arrow-right"></i> Sign out
                </button>
            </form>
        </aside>

        <!-- Mobile offcanvas -->
        <div class="offcanvas offcanvas-start text-bg-dark d-lg-none" tabindex="-1" id="mobileNav">
            <div class="offcanvas-header">
                <h5 class="offcanvas-title">Staff Loan Portal</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
            </div>
            <div class="offcanvas-body">
                <ul class="nav flex-column sq-nav">
                    @foreach ($navItems as $item)
                        <li class="nav-item">
                            <a href="{{ route($item['route']) }}" class="nav-link {{ request()->routeIs($item['route']) ? 'active' : '' }}">
                                <i class="bi {{ $item['icon'] }}"></i> {{ $item['label'] }}
                            </a>
                        </li>
                    @endforeach
                    @if (auth()->user()->isAdmin())
                        <li class="sq-nav-section mt-3">Admin</li>
                        @foreach ($adminItems as $item)
                            <li class="nav-item">
                                <a href="{{ route($item['route']) }}" class="nav-link {{ request()->routeIs($item['route']) ? 'active' : '' }}">
                                    <i class="bi {{ $item['icon'] }}"></i> {{ $item['label'] }}
                                </a>
                            </li>
                        @endforeach
                    @endif
                </ul>
                <form method="POST" action="{{ route('logout') }}" class="mt-3">
                    @csrf
                    <button class="btn btn-outline-light btn-sm w-100" type="submit"><i class="bi bi-box-arrow-right"></i> Sign out</button>
                </form>
            </div>
        </div>
        @endauth

        <div class="sq-main">
            @auth
            <header class="sq-topbar">
                <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileNav">
                    <i class="bi bi-list"></i>
                </button>
                <div class="crumbs">
                    <a href="{{ route('loans.dashboard') }}"><i class="bi bi-house-door"></i> Home</a>
                    @if (!request()->routeIs('loans.dashboard') && !request()->routeIs('home'))
                        <span class="mx-2">/</span>
                        <span class="text-dark">{{ ucwords(str_replace(['loans.', 'admin.', '.', '-'], ['', 'Admin ', ' ', ' '], request()->route()->getName())) }}</span>
                    @endif
                </div>
                <div class="ms-auto small text-muted d-none d-md-block d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm sq-tour-btn" data-tour="tour-replay" onclick="window.startTour && window.startTour(true)">
                        <i class="bi bi-compass me-1"></i> Take a tour
                    </button>
                    <span><i class="bi bi-calendar3"></i> {{ now()->format('D, M j Y') }}</span>
                </div>
            </header>
            @endauth

            <main class="sq-content">
                {{ $slot }}
            </main>
        </div>
    </div>

    <!-- Flash toast -->
    @if (session('success') || session('error'))
        <div class="toast-region">
            <div class="toast align-items-center text-bg-{{ session('success') ? 'success' : 'danger' }} border-0 show" role="alert">
                <div class="d-flex">
                    <div class="toast-body">
                        <i class="bi {{ session('success') ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' }} me-2"></i>
                        {{ session('success') ?? session('error') }}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
        </div>
        <script>setTimeout(() => document.querySelectorAll('.toast').forEach(t => bootstrap.Toast.getOrCreateInstance(t).hide()), 4000);</script>
    @endif

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>

    @auth
        @include('partials.onboarding-tour')
    @endauth

    @livewireScripts
</body>

</html>

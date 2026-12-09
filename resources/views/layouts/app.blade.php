<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') - {{ \App\Models\Setting::get('site_name', 'Moodle Based LMS') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        .sidebar { width: 260px; min-height: 100vh; background: #0b2a6b; }
        .sidebar .nav-link { color: rgba(255,255,255,.85); border-radius: .5rem; margin: .15rem .5rem; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: rgba(255,255,255,.12); color: #fff; }
        .sidebar .brand { color: #fff; font-weight: 700; }
        @media (max-width: 991.98px) { .sidebar { position: fixed; z-index: 1040; transform: translateX(-100%); transition: transform .25s; } .sidebar.show { transform: translateX(0); } }
    </style>
    <script>
        window.addEventListener('pageshow', function (e) { if (e.persisted) { window.location.reload(); } });
    </script>
</head>
<body class="bg-light">
@auth
@php $role = auth()->user()->role; $unread = auth()->user()->notices()->where('is_read', false)->count(); @endphp
<div class="d-flex">
    <aside class="sidebar d-flex flex-column p-3" id="sidebar">
        <a href="{{ route('dashboard') }}" class="brand d-flex align-items-center mb-3 text-decoration-none fs-5">🎓 {{ \App\Models\Setting::get('site_name', 'Moodle Based LMS') }}</a>
        <hr class="border-light opacity-25">
        <ul class="nav nav-pills flex-column mb-auto">
            <li class="nav-item"><a class="nav-link" href="{{ route('dashboard') }}"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
            @if(in_array($role, ['super_admin','admin']))
                <li class="nav-item"><a class="nav-link" href="{{ route('users.index') }}"><i class="bi bi-people me-2"></i>Users</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('courses.index') }}"><i class="bi bi-book me-2"></i>Courses</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('enroll.index') }}"><i class="bi bi-person-plus me-2"></i>Enroll</a></li>
            @endif
            @if(in_array($role, ['super_admin','admin','teacher']))
                <li class="nav-item"><a class="nav-link" href="{{ route('reports') }}"><i class="bi bi-bar-chart me-2"></i>Reports</a></li>
            @endif
            @if($role === 'super_admin')
                <li class="nav-item"><a class="nav-link" href="{{ route('settings.index') }}"><i class="bi bi-gear me-2"></i>System Settings</a></li>
            @endif
            <li class="nav-item"><a class="nav-link" href="{{ route('notices') }}"><i class="bi bi-bell me-2"></i>Notifications @if($unread)<span class="badge bg-danger ms-1">{{ $unread }}</span>@endif</a></li>
        </ul>
        <hr class="border-light opacity-25">
        <div class="text-white-50 small">v1.0</div>
    </aside>
    <div class="flex-grow-1">
        <nav class="navbar navbar-light bg-white border-bottom px-3 d-flex justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-outline-secondary d-lg-none" onclick="document.getElementById('sidebar').classList.toggle('show')"><i class="bi bi-list"></i></button>
                <span class="navbar-text fw-semibold">@yield('title', 'Dashboard')</span>
            </div>
            <div class="dropdown">
                <button class="btn btn-light dropdown-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle fs-5"></i>
                    <span class="d-none d-md-inline">{{ auth()->user()->name }}</span>
                    <span class="badge bg-info text-dark">{{ auth()->user()->roleLabel() }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li class="px-3 py-2">
                        <div class="fw-semibold">{{ auth()->user()->name }}</div>
                        <div class="small text-muted">{{ auth()->user()->email }}</div>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="{{ route('dashboard') }}"><i class="bi bi-person me-2"></i>My Profile</a></li>
                    <li><a class="dropdown-item" href="{{ route('notices') }}"><i class="bi bi-bell me-2"></i>Notifications @if($unread)<span class="badge bg-danger ms-1">{{ $unread }}</span>@endif</a></li>
                    @if($role === 'super_admin')
                        <li><a class="dropdown-item" href="{{ route('settings.index') }}"><i class="bi bi-gear me-2"></i>Preferences</a></li>
                    @endif
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Log out</button>
                        </form>
                    </li>
                </ul>
            </div>
        </nav>
        <main class="p-4">
            @if(session('ok'))<div class="alert alert-success">{{ session('ok') }}</div>@endif
            @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
            @yield('content')
        </main>
    </div>
</div>
@else
<main class="container py-4">
    @if(session('ok'))<div class="alert alert-success">{{ session('ok') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
    @yield('content')
</main>
@endauth
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

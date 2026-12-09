<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') - {{ \App\Models\Setting::get('site_name', 'Moodle Based LMS') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script>
        // Back thichda browser le purano page (purano token sahit) dekhayo bhane reload garne
        window.addEventListener('pageshow', function (e) {
            if (e.persisted) { window.location.reload(); }
        });
    </script>
</head>
<body class="bg-light">
@auth
@php $role = auth()->user()->role; $unread = auth()->user()->notices()->where('is_read', false)->count(); @endphp
<nav class="navbar navbar-expand-lg navbar-dark" style="background:#0b2a6b">
    <div class="container">
        <a class="navbar-brand fw-bold" href="{{ route('dashboard') }}">🎓 {{ \App\Models\Setting::get('site_name', 'Moodle Based LMS') }}</a>
        <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="{{ route('dashboard') }}">Dashboard</a></li>
                @if(in_array($role, ['super_admin','admin']))
                    <li class="nav-item"><a class="nav-link" href="{{ route('users.index') }}">Users</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('courses.index') }}">Courses</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('enroll.index') }}">Enroll</a></li>
                @endif
                @if(in_array($role, ['super_admin','admin','teacher']))
                    <li class="nav-item"><a class="nav-link" href="{{ route('reports') }}">Reports</a></li>
                @endif
                @if($role === 'super_admin')
                    <li class="nav-item"><a class="nav-link" href="{{ route('settings.index') }}">System Settings</a></li>
                @endif
                <li class="nav-item"><a class="nav-link" href="{{ route('notices') }}">Notifications @if($unread)<span class="badge bg-danger">{{ $unread }}</span>@endif</a></li>
            </ul>
            <span class="navbar-text me-3">{{ auth()->user()->name }} <span class="badge bg-info text-dark">{{ auth()->user()->roleLabel() }}</span></span>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-sm btn-outline-light">Logout</button></form>
        </div>
    </div>
</nav>
@endauth
<main class="container py-4">
    @if(session('ok'))<div class="alert alert-success">{{ session('ok') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
    @yield('content')
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
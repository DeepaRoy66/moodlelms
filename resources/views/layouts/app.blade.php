
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

    <title>
        @yield('title', 'Dashboard') -
        {{ \App\Models\Setting::get('site_name', 'Moodle Based LMS') }}
    </title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    @vite('resources/css/app.css')

    <style>
        :root {
            --sidebar-width: 260px;
            --sidebar-bg: #0b2a6b;
            --sidebar-hover: rgba(255,255,255,.12);
        }

        body.lms-app {
            min-height: 100vh;
            background: #f5f7fb;
        }

        .lms-sidebar {
            width: var(--sidebar-width);
            min-height: 100vh;
            background: var(--sidebar-bg);
            color: white;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            transition: transform .25s ease;
        }

        .lms-sidebar .brand {
            color: white;
            font-size: 1.15rem;
            font-weight: 700;
            text-decoration: none;
            overflow-wrap: anywhere;
        }

        .lms-sidebar .nav-link {
            color: rgba(255,255,255,.85);
            border-radius: .5rem;
            margin: .15rem 0;
            padding: .7rem .85rem;
            transition: background .2s ease;
        }

        .lms-sidebar .nav-link:hover,
        .lms-sidebar .nav-link.active {
            color: #fff;
            background: var(--sidebar-hover);
        }

        .lms-sidebar .nav-link i {
            width: 22px;
            display: inline-block;
        }

        .lms-navbar {
            min-height: 64px;
            background: white;
            border-bottom: 1px solid #e9edf3;
        }

        .lms-main {
            min-width: 0;
        }

        .lms-content {
            padding: 1.5rem;
        }

        .sidebar-overlay {
            display: none;
        }

        @media (max-width: 991.98px) {
            .lms-sidebar {
                position: fixed;
                inset: 0 auto 0 0;
                z-index: 1050;
                height: 100dvh;
                overflow-y: auto;
                transform: translateX(-100%);
            }

            .lms-sidebar.show {
                transform: translateX(0);
            }

            .sidebar-overlay.show {
                display: block;
                position: fixed;
                inset: 0;
                z-index: 1040;
                background: rgba(0,0,0,.45);
            }

            .lms-content {
                padding: 1rem;
            }
        }
    </style>

    <script>
        // Handle pages restored from browser back-forward cache.
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                window.location.reload();
            }
        });
    </script>
</head>

<body class="lms-app">

@auth

@php
    $user = auth()->user();
    $role = $user->role;
    $unread = $user->notices()
        ->where('is_read', false)
        ->count();
@endphp

<div class="d-flex min-vh-100">

    <!-- Sidebar -->
    <aside class="lms-sidebar p-3" id="sidebar">

        <a href="{{ route('dashboard') }}"
           class="brand d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-mortarboard-fill"></i>
            <span>{{ \App\Models\Setting::get('site_name', 'Moodle Based LMS') }}</span>
        </a>

        <hr class="border-light opacity-25">

        <ul class="nav nav-pills flex-column mb-auto">

            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"
                   href="{{ route('dashboard') }}">
                    <i class="bi bi-speedometer2 me-2"></i>
                    Dashboard
                </a>
            </li>

            @if(in_array($role, ['super_admin', 'admin']))

                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}"
                       href="{{ route('users.index') }}">
                        <i class="bi bi-people me-2"></i>
                        Users
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('courses.*') ? 'active' : '' }}"
                       href="{{ route('courses.index') }}">
                        <i class="bi bi-book me-2"></i>
                        Courses
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('enroll.*') ? 'active' : '' }}"
                       href="{{ route('enroll.index') }}">
                        <i class="bi bi-person-plus me-2"></i>
                        Enroll
                    </a>
                </li>

            @endif

            @if(in_array($role, ['super_admin', 'admin', 'teacher']))

                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('reports') ? 'active' : '' }}"
                       href="{{ route('reports') }}">
                        <i class="bi bi-bar-chart me-2"></i>
                        Reports
                    </a>
                </li>

            @endif

            @if($role === 'super_admin')

                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}"
                       href="{{ route('settings.index') }}">
                        <i class="bi bi-gear me-2"></i>
                        System Settings
                    </a>
                </li>

            @endif

            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('notices') ? 'active' : '' }}"
                   href="{{ route('notices') }}">
                    <i class="bi bi-bell me-2"></i>
                    Notifications

                    @if($unread)
                        <span class="badge bg-danger ms-1">{{ $unread }}</span>
                    @endif
                </a>
            </li>

        </ul>

        <hr class="border-light opacity-25">

        <div class="text-white-50 small">
            <i class="bi bi-shield-check me-1"></i>
            LMS Version 1.0
        </div>

    </aside>

    <!-- Mobile overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Main application -->
    <div class="lms-main flex-grow-1">

        <!-- Top navbar -->
        <nav class="navbar lms-navbar px-3 d-flex justify-content-between">

            <div class="d-flex align-items-center gap-2">

                <button class="btn btn-outline-secondary d-lg-none"
                        type="button"
                        id="sidebarToggle"
                        aria-label="Toggle navigation">
                    <i class="bi bi-list fs-5"></i>
                </button>

                <span class="fw-semibold">
                    @yield('title', 'Dashboard')
                </span>

            </div>

            <!-- User dropdown -->
            <div class="dropdown">

                <button class="btn btn-light dropdown-toggle d-flex align-items-center gap-2"
                        type="button"
                        data-bs-toggle="dropdown"
                        aria-expanded="false">

                    <i class="bi bi-person-circle fs-5"></i>

                    <span class="d-none d-md-inline">
                        {{ $user->name }}
                    </span>

                    <span class="badge bg-info text-dark">
                        {{ $user->roleLabel() }}
                    </span>

                </button>

                <ul class="dropdown-menu dropdown-menu-end shadow-sm">

                    <li class="px-3 py-2">
                        <div class="fw-semibold">{{ $user->name }}</div>
                        <div class="small text-muted">{{ $user->email }}</div>
                    </li>

                    <li><hr class="dropdown-divider"></li>

                    <li>
                        <a class="dropdown-item" href="{{ route('dashboard') }}">
                            <i class="bi bi-person me-2"></i>
                            My Profile
                        </a>
                    </li>

                    <li>
                        <a class="dropdown-item" href="{{ route('notices') }}">
                            <i class="bi bi-bell me-2"></i>
                            Notifications

                            @if($unread)
                                <span class="badge bg-danger ms-1">{{ $unread }}</span>
                            @endif
                        </a>
                    </li>

                    @if($role === 'super_admin')
                        <li>
                            <a class="dropdown-item" href="{{ route('settings.index') }}">
                                <i class="bi bi-gear me-2"></i>
                                Preferences
                            </a>
                        </li>
                    @endif

                    <li><hr class="dropdown-divider"></li>

                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <button type="submit" class="dropdown-item text-danger">
                                <i class="bi bi-box-arrow-right me-2"></i>
                                Log out
                            </button>
                        </form>
                    </li>

                </ul>

            </div>

        </nav>

        <!-- Page content -->
        <main class="lms-content">

            @if(session('ok'))
                <div class="alert alert-success alert-dismissible fade show"
                     role="status">
                    {{ session('ok') }}

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="alert"
                            aria-label="Close"></button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger" role="alert">

                    <strong>Please review the following:</strong>

                    <ul class="mb-0 mt-1">
                        @foreach($errors->all() as $e)
                            <li>{{ $e }}</li>
                        @endforeach
                    </ul>

                </div>
            @endif

            @yield('content')

        </main>

    </div>

</div>

@else

<!-- Guest / Login layout -->
<main class="container py-4">

    @if(session('ok'))
        <div class="alert alert-success" role="status">
            {{ session('ok') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger" role="alert">

            <strong>Please review the following:</strong>

            <ul class="mb-0 mt-1">
                @foreach($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>

        </div>
    @endif

    @yield('content')

</main>

@endauth

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Mobile sidebar controls
    (function () {
        const sidebar = document.getElementById('sidebar');
        const toggle = document.getElementById('sidebarToggle');
        const overlay = document.getElementById('sidebarOverlay');

        if (!sidebar || !toggle || !overlay) return;

        function closeSidebar() {
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
        }

        toggle.addEventListener('click', function () {
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        });

        overlay.addEventListener('click', closeSidebar);

        sidebar.querySelectorAll('.nav-link').forEach(function (link) {
            link.addEventListener('click', closeSidebar);
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') closeSidebar();
        });
    })();

    // Restore active Bootstrap tab for each page
    (function () {
        const key = 'lms-active-tab:' + window.location.pathname;
        const tabs = document.querySelectorAll('[data-bs-toggle="tab"]');

        tabs.forEach(function (tab) {
            tab.addEventListener('shown.bs.tab', function (event) {
                try {
                    sessionStorage.setItem(
                        key,
                        event.target.getAttribute('data-bs-target')
                    );
                } catch (_) {}
            });
        });

        try {
            const target = window.location.hash || sessionStorage.getItem(key);

            const tab = target && Array.from(tabs).find(function (item) {
                return item.getAttribute('data-bs-target') === target;
            });

            if (tab && window.bootstrap) {
                bootstrap.Tab.getOrCreateInstance(tab).show();
            }
        } catch (_) {}
    })();
</script>

</body>
</html>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Tiket Bus Online') - {{ config('app.name', 'BusTicket') }}</title>
    <meta name="description" content="Pesan tiket bus online: pilih kursi, bayar, dan dapatkan e-tiket dalam hitungan menit.">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    @stack('styles')

    <style>
        :root { --primary: #00a2ff; --primary-dark: #0088cc; --shadow: 0 2px 10px rgba(0, 0, 0, .08); }
        body { font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; color: #333; background: #f7f9fb; min-height: 100vh; display: flex; flex-direction: column; }
        main { flex: 1; }
        .navbar { background: #fff; box-shadow: 0 1px 3px rgba(0, 0, 0, .1); }
        .navbar-brand { font-weight: 700; font-size: 1.4rem; color: var(--primary) !important; }
        .nav-link { font-weight: 500; color: #495057 !important; }
        .nav-link:hover, .nav-link.active { color: var(--primary) !important; }
        .btn-primary { background: var(--primary); border-color: var(--primary); font-weight: 600; }
        .btn-primary:hover, .btn-primary:focus { background: var(--primary-dark); border-color: var(--primary-dark); }
        .text-primary { color: var(--primary) !important; }
        .card { border: none; border-radius: 10px; box-shadow: var(--shadow); }
        .table th { background: #f8f9fa; font-weight: 600; color: #495057; white-space: nowrap; }
        .stat-card { background: #fff; border-radius: 10px; box-shadow: var(--shadow); padding: 1.25rem; height: 100%; }
        .stat-card .number { font-size: 1.6rem; font-weight: 700; }
        .hero { background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%); color: #fff; border-radius: 14px; }
        .footer { background: #fff; border-top: 1px solid #e9ecef; padding: 1.5rem 0; margin-top: 3rem; }
        .admin-nav .nav-link { padding: .35rem .8rem !important; border-radius: 6px; }
        .admin-nav .nav-link.active { background: rgba(0, 162, 255, .1); }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light sticky-top">
        <div class="container">
            <a class="navbar-brand" href="{{ auth()->check() && auth()->user()->isAdmin() ? route('admin.dashboard') : route('home') }}">
                <i class="fas fa-bus me-2"></i>{{ config('app.name', 'BusTicket') }}
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-label="Menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    @if(! auth()->check() || ! auth()->user()->isAdmin())
                        <li class="nav-item"><a class="nav-link @if(request()->routeIs('schedules.*')) active @endif" href="{{ route('schedules.public') }}"><i class="fas fa-search me-1"></i>Cari Tiket</a></li>
                    @endif
                    @auth
                        @if(auth()->user()->isAdmin())
                            <li class="nav-item"><a class="nav-link @if(request()->routeIs('admin.*')) active @endif" href="{{ route('admin.dashboard') }}"><i class="fas fa-gauge me-1"></i>Panel Admin</a></li>
                        @else
                            <li class="nav-item"><a class="nav-link @if(request()->routeIs('user.dashboard')) active @endif" href="{{ route('user.dashboard') }}"><i class="fas fa-house me-1"></i>Dashboard</a></li>
                            <li class="nav-item"><a class="nav-link @if(request()->routeIs('user.bookings*')) active @endif" href="{{ route('user.bookings') }}"><i class="fas fa-ticket-alt me-1"></i>Tiket Saya</a></li>
                        @endif
                    @endauth
                </ul>
                <ul class="navbar-nav">
                    @auth
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user-circle me-1"></i>{{ auth()->user()->name }}
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                @unless(auth()->user()->isAdmin())
                                    <li><a class="dropdown-item" href="{{ route('user.profile') }}"><i class="fas fa-user me-2"></i>Profil</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                @endunless
                                <li>
                                    <form method="POST" action="{{ route('logout') }}">@csrf
                                        <button type="submit" class="dropdown-item"><i class="fas fa-sign-out-alt me-2"></i>Keluar</button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    @else
                        <li class="nav-item"><a class="nav-link" href="{{ route('login') }}"><i class="fas fa-sign-in-alt me-1"></i>Masuk</a></li>
                        <li class="nav-item"><a class="btn btn-outline-primary ms-lg-2" href="{{ route('register') }}">Daftar</a></li>
                    @endauth
                </ul>
            </div>
        </div>
    </nav>

    @if(auth()->check() && auth()->user()->isAdmin())
        <div class="bg-white border-bottom">
            <div class="container py-2">
                <ul class="nav admin-nav flex-nowrap overflow-auto small">
                    <li class="nav-item"><a class="nav-link @if(request()->routeIs('admin.dashboard')) active @endif" href="{{ route('admin.dashboard') }}">Ringkasan</a></li>
                    <li class="nav-item"><a class="nav-link @if(request()->routeIs('admin.bookings.*')) active @endif" href="{{ route('admin.bookings.index') }}">Pemesanan</a></li>
                    <li class="nav-item"><a class="nav-link @if(request()->routeIs('admin.schedules.*')) active @endif" href="{{ route('admin.schedules.index') }}">Jadwal</a></li>
                    <li class="nav-item"><a class="nav-link @if(request()->routeIs('admin.routes.*')) active @endif" href="{{ route('admin.routes.index') }}">Rute</a></li>
                    <li class="nav-item"><a class="nav-link @if(request()->routeIs('admin.buses.*')) active @endif" href="{{ route('admin.buses.index') }}">Armada Bus</a></li>
                    <li class="nav-item"><a class="nav-link @if(request()->routeIs('admin.users.*')) active @endif" href="{{ route('admin.users.index') }}">Pengguna</a></li>
                </ul>
            </div>
        </div>
    @endif

    <main class="py-4">
        <div class="container">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-circle-exclamation me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif
        </div>
        @yield('content')
    </main>

    <footer class="footer">
        <div class="container d-flex flex-column flex-md-row justify-content-between gap-2 small text-muted">
            <span>&copy; {{ date('Y') }} {{ config('app.name', 'BusTicket') }}. Semua hak dilindungi.</span>
            <span>Butuh bantuan? <a href="mailto:{{ config('mail.from.address') }}">{{ config('mail.from.address') }}</a></span>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>

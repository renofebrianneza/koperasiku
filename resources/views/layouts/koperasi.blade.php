<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'KoperasiKu') - KoperasiKu</title>
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root { --sidebar-w: 250px; }
        body { font-family: 'Source Sans 3', system-ui, -apple-system, 'Segoe UI', sans-serif; background: #f4f6f9; color: #243247; }
        .card { border: 0; border-radius: 8px; }
        .card-outline { border-top: 3px solid #0d6efd; }

        /* Sidebar */
        .sidebar { position: fixed; inset: 0 auto 0 0; width: var(--sidebar-w); background: #0d1117; color: #c9d1d9;
                   overflow-y: auto; z-index: 1040; transition: transform .2s ease; }
        .sidebar .brand { display: flex; align-items: center; justify-content: center; gap: .5rem; padding: 1rem;
                          color: #fff; font-weight: 700; font-size: 1.15rem; text-decoration: none;
                          border-bottom: 1px solid #1f2937; }
        .sidebar .user-card { display: flex; align-items: center; gap: .75rem; padding: 1rem; border-bottom: 1px solid #1f2937; }
        .sidebar .user-card .bi { font-size: 2rem; color: #9ca3af; }
        .avatar { border-radius: 50%; object-fit: cover; flex-shrink: 0; background: #1f2937; }
        .avatar-lg { width: 48px; height: 48px; border: 2px solid #374151; }
        .avatar-sm { width: 30px; height: 30px; }
        .sidebar .user-card .name { color: #fff; font-weight: 600; line-height: 1.1; word-break: break-word; }
        .sidebar .user-card .role { font-size: .75rem; color: #9ca3af; }
        .sidebar .nav-heading { font-size: .65rem; letter-spacing: .08em; text-transform: uppercase; color: #6b7280;
                                padding: 1rem 1rem .35rem; font-weight: 700; }
        .sidebar .nav-link { color: #c9d1d9; border-radius: 6px; margin: 2px 10px; padding: .55rem .75rem;
                             display: flex; gap: .65rem; align-items: center; font-size: .95rem; }
        .sidebar .nav-link:hover { background: #1f2937; color: #fff; }
        .sidebar .nav-link.active { background: #0d6efd; color: #fff; }
        .sidebar .nav-link .bi { width: 1.2rem; text-align: center; }

        /* Konten */
        .main { margin-left: var(--sidebar-w); min-height: 100vh; display: flex; flex-direction: column; }
        .topbar { background: #fff; border-bottom: 1px solid #dee2e6; padding: .6rem 1.25rem;
                  display: flex; align-items: center; justify-content: space-between; }
        .content-wrapper { flex: 1; }
        .content-wrapper .container { max-width: 100%; }
        @media (max-width: 991.98px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.show { transform: none; }
            .main { margin-left: 0; }
        }

        /* Kartu statistik */
        .stat-card { display: block; position: relative; overflow: hidden; border-radius: 8px; color: #fff;
                     padding: 1rem 1.1rem; text-decoration: none; box-shadow: 0 1px 3px rgba(0,0,0,.15);
                     transition: transform .1s ease, box-shadow .1s ease; }
        .stat-card:hover { color: #fff; transform: translateY(-2px); box-shadow: 0 4px 10px rgba(0,0,0,.2); }
        .stat-card .num { font-size: 2rem; font-weight: 700; line-height: 1.1; }
        .stat-card .label { font-size: .9rem; }
        .stat-card .stat-icon { position: absolute; right: 14px; top: 50%; transform: translateY(-50%);
                                font-size: 3.4rem; opacity: .25; }
        .stat-card.active { outline: 3px solid rgba(13,110,253,.35); outline-offset: 2px; }
        .bg-stat-blue { background: #1a7fc4; }
        .bg-stat-orange { background: #d59a0b; }
        .bg-stat-green { background: #1a9a2a; }
        .bg-stat-indigo { background: #1347e0; }
        .bg-stat-red { background: #d9363e; }
        .bg-stat-teal { background: #138496; }
        .bg-stat-gray { background: #5b6672; }
        .stat-card .num-sm { font-size: 1.55rem; }
        .stat-card .sub { font-size: .78rem; opacity: .85; margin-top: .15rem; }

        /* Submenu sidebar (Laporan) */
        .sidebar .nav-link .chevron { margin-left: auto; width: auto; font-size: .75rem; transition: transform .2s ease; }
        .sidebar .nav-link[aria-expanded="true"] .chevron { transform: rotate(180deg); }
        .sidebar .nav-link.parent-active { color: #fff; }
        .sidebar .nav-sub .nav-link { padding-left: 1.4rem; font-size: .9rem; }
        .sidebar .nav-sub .nav-link .bi { font-size: .7rem; }

        /* Cetak laporan */
        .print-only { display: none; }
        @media print {
            @page { size: A4 landscape; margin: 12mm; }
            body { background: #fff !important; }
            .sidebar, .topbar, footer, .no-print { display: none !important; }
            .main { margin-left: 0 !important; }
            .container-fluid { padding: 0 !important; }
            .card { box-shadow: none !important; border: 0 !important; }
            .card-outline { border-top: 0 !important; }
            .print-only { display: block !important; }
            .stat-card { color: #000 !important; background: #fff !important; border: 1px solid #999; box-shadow: none !important; }
            .stat-card .stat-icon { display: none; }
            .table-responsive { overflow: visible !important; }
            table { font-size: 11px; }
            thead { display: table-header-group; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    @php($user = auth()->user())

    <aside class="sidebar" id="sidebar">
        <a class="brand" href="{{ route('dashboard') }}"><i class="bi bi-bank2"></i> KoperasiKu</a>

        <div class="user-card">
            @if($user->fotoUrl())
                <img src="{{ $user->fotoUrl() }}" alt="{{ $user->name }}" class="avatar avatar-lg">
            @else
                <i class="bi bi-person-circle"></i>
            @endif
            <div>
                <div class="name">{{ $user->name }}</div>
                <div class="role">{{ ucfirst($user->role) }}</div>
            </div>
        </div>

        <nav class="nav flex-column pb-4">
            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>

            @if($user->hasAnyRole(['admin', 'pengurus']))
            <div class="nav-heading">Manajemen Koperasi</div>
            <a class="nav-link {{ request()->routeIs('anggota.*') ? 'active' : '' }}" href="{{ route('anggota.index') }}">
                <i class="bi bi-people-fill"></i> Data Anggota
            </a>

            <div class="nav-heading">Transaksi Koperasi</div>
            <a class="nav-link {{ request()->routeIs('simpanan.*') ? 'active' : '' }}" href="{{ route('simpanan.index') }}">
                <i class="bi bi-wallet2"></i> Simpanan
            </a>
            <a class="nav-link {{ request()->routeIs('pinjaman.*') ? 'active' : '' }}" href="{{ route('pinjaman.index') }}">
                <i class="bi bi-cash-coin"></i> Manajemen Pinjaman
            </a>
            <a class="nav-link {{ request()->routeIs('angsuran.*') ? 'active' : '' }}" href="{{ route('angsuran.index') }}">
                <i class="bi bi-receipt"></i> Manajemen Angsuran
            </a>

                @php($laporanAktif = request()->routeIs('laporan.*'))
                <div class="nav-heading">Laporan</div>
                <a class="nav-link {{ $laporanAktif ? 'parent-active' : '' }}" data-bs-toggle="collapse" href="#menuLaporan"
                   role="button" aria-expanded="{{ $laporanAktif ? 'true' : 'false' }}" aria-controls="menuLaporan">
                    <i class="bi bi-bar-chart-line-fill"></i> Laporan <i class="bi bi-chevron-down chevron"></i>
                </a>
                <div class="collapse nav-sub {{ $laporanAktif ? 'show' : '' }}" id="menuLaporan">
                    <a class="nav-link {{ request()->routeIs('laporan.pinjaman') ? 'active' : '' }}" href="{{ route('laporan.pinjaman') }}">
                        <i class="bi bi-circle"></i> Laporan Pinjaman
                    </a>
                    <a class="nav-link {{ request()->routeIs('laporan.simpanan') ? 'active' : '' }}" href="{{ route('laporan.simpanan') }}">
                        <i class="bi bi-circle"></i> Laporan Simpanan
                    </a>
                    <a class="nav-link {{ request()->routeIs('laporan.angsuran') ? 'active' : '' }}" href="{{ route('laporan.angsuran') }}">
                        <i class="bi bi-circle"></i> Laporan Angsuran
                    </a>
                </div>
            @endif

            @if($user->role === 'admin')
                <div class="nav-heading">Pengaturan Sistem</div>
                <a class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">
                    <i class="bi bi-person-gear"></i> Manajemen User
                </a>
            @endif

            @if($user->isUser())
                <div class="nav-heading">Area Anggota</div>
                <a class="nav-link {{ request()->routeIs('transaksi.saya') ? 'active' : '' }}" href="{{ route('transaksi.saya') }}">
                    <i class="bi bi-file-earmark-text"></i> Transaksi Saya
                </a>
            @endif
        </nav>
    </aside>

    <div class="main">
        <header class="topbar">
            <button class="btn btn-link text-dark p-0 fs-4" type="button" id="sidebarToggle" aria-label="Buka/tutup menu">
                <i class="bi bi-list"></i>
            </button>

            <div class="dropdown">
                <a href="#" class="text-dark text-decoration-none dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                    @if($user->fotoUrl())
                        <img src="{{ $user->fotoUrl() }}" alt="{{ $user->name }}" class="avatar avatar-sm align-middle">
                    @else
                        <i class="bi bi-person-circle fs-5 align-middle"></i>
                    @endif
                    <span class="ms-1">{{ $user->name }}</span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2"></i>Profil</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                        </form>
                    </li>
                </ul>
            </div>
        </header>

        <main class="content-wrapper">
            @yield('content')
        </main>

        <footer class="text-center text-muted py-3">
            <small>&copy; {{ date('Y') }} KoperasiKu</small>
        </footer>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            const sidebar = document.getElementById('sidebar');
            document.getElementById('sidebarToggle').addEventListener('click', function () {
                if (window.innerWidth >= 992) {
                    const hidden = sidebar.style.transform === 'translateX(-100%)';
                    sidebar.style.transform = hidden ? '' : 'translateX(-100%)';
                    document.querySelector('.main').style.marginLeft = hidden ? '' : '0';
                } else {
                    sidebar.classList.toggle('show');
                }
            });
            document.querySelector('.main').addEventListener('click', function () {
                if (window.innerWidth < 992) sidebar.classList.remove('show');
            });
        })();
    </script>
</body>
</html>

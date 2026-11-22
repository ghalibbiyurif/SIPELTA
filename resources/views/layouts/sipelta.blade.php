<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SIPELTA')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="sipelta-body">
    @php($role = session('supabase_user.role', 'admin'))
    <div class="sipelta-shell">
        <aside class="sipelta-sidebar">
            <div class="brand-box">
                <div class="brand-mark">S</div>
                <div class="brand-text">
                    <div class="brand-name">SIPELTA</div>
                    <div class="brand-sub">SMAN 1 CILEUNYI</div>
                </div>
            </div>

            <nav class="side-nav">
                <div class="nav-label">Menu utama</div>
                <a href="{{ route('admin.dashboard') }}" class="nav-item{{ request()->routeIs('admin.dashboard') ? ' active' : '' }}">
                    <span class="nav-icon">▣</span>
                    <span>Dashboard</span>
                </a>
                <a href="{{ route('admin.trends') }}" class="nav-item{{ request()->routeIs('admin.trends') ? ' active' : '' }}">
                    <span class="nav-icon">◈</span>
                    <span>Tren Pelanggaran</span>
                </a>
                <a href="{{ route('admin.dashboard') }}#riwayat" class="nav-item">
                    <span class="nav-icon">◍</span>
                    <span>Riwayat Pelanggaran</span>
                </a>
                <a href="{{ route('data-master') }}" class="nav-item{{ request()->routeIs('data-master', 'students.*', 'master-data.*') ? ' active' : '' }}">
                    <span class="nav-icon">◎</span>
                    <span>Kelola Data Master</span>
                </a>
            </nav>

            <a href="{{ route('login') }}" class="sidebar-user" aria-label="Kembali ke halaman login untuk memilih peran">
                <span class="user-avatar">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(session('supabase_user.full_name', 'A'), 0, 1)) }}</span>
                <span class="sidebar-user-identity">
                    <span class="user-name">{{ session('supabase_user') ? session('supabase_user.full_name') : 'Kembali ke Login' }}</span>
                    <span class="user-role">Pilih peran: Admin</span>
                </span>
                <span aria-hidden="true">↪</span>
            </a>

            @if (session('supabase_user'))
                <form action="{{ route('logout') }}" method="POST" id="logout-form" style="padding: 10px 16px;">
                    @csrf
                    <button type="submit" class="ghost-btn small" style="width: 100%; justify-content: center; background: rgba(255,255,255,0.1); color: #fff; border: 1px solid rgba(255,255,255,0.2);">Keluar</button>
                </form>
            @endif
        </aside>

        <main class="sipelta-page">
            @yield('content')
        </main>
    </div>
</body>
</html>

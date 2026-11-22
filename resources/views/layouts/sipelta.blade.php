<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SIPELTA')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="sipelta-body">
    @php($role = session('supabase_user.role'))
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
                <div class="nav-label">{{ $role === 'osis' ? 'Akses Pengurus OSIS' : 'Menu utama' }}</div>
                <a href="{{ $role === 'admin' ? route('admin.dashboard') : ($role === 'osis' ? route('osis.dashboard') : route('guru.dashboard')) }}" class="nav-item {{ request()->routeIs('admin.dashboard', 'guru.dashboard', 'osis.dashboard') ? 'active' : '' }}">
                    <span class="nav-icon">▣</span>
                    <span>Dashboard</span>
                </a>
                @if (in_array($role, ['admin', 'guru'], true))
                    <a href="{{ route('guru.dashboard') }}#form-laporan" class="nav-item">
                        <span class="nav-icon">◫</span>
                        <span>Catat Keterlambatan</span>
                    </a>
                    <a href="{{ route('guru.dashboard') }}#form-sitaan" class="nav-item">
                        <span class="nav-icon">◌</span>
                        <span>Periksa Barang Bawaan</span>
                    </a>
                @endif
                @if (in_array($role, ['admin', 'guru'], true))
                    <a href="{{ route('guru.dashboard') }}#verifikasi" class="nav-item">
                        <span class="nav-icon">◈</span>
                        <span>Verifikasi Laporan</span>
                    </a>
                    <a href="{{ route('guru.dashboard') }}#riwayat" class="nav-item">
                        <span class="nav-icon">◍</span>
                        <span>Riwayat Pelanggaran</span>
                    </a>
                @endif
                @if ($role === 'osis')
                    <a href="{{ route('osis.dashboard') }}#form-inspeksi" class="nav-item">
                        <span class="nav-icon">◌</span>
                        <span>Periksa Kerapihan Siswa</span>
                    </a>
                    <a href="{{ route('osis.dashboard') }}#riwayat-saya" class="nav-item">
                        <span class="nav-icon">◍</span>
                        <span>Riwayat Laporan Saya</span>
                    </a>
                @endif
                @if ($role === 'admin')
                    <a href="{{ route('admin.dashboard') }}#riwayat" class="nav-item">
                    <span class="nav-icon">◍</span>
                    <span>Riwayat Pelanggaran</span>
                    </a>
                    <a href="{{ route('data-master') }}" class="nav-item {{ request()->routeIs('data-master', 'students.*', 'master-data.*') ? 'active' : '' }}">
                        <span class="nav-icon">◎</span>
                        <span>Kelola Data Master</span>
                    </a>
                @endif
            </nav>

            <div class="sidebar-user">
                <div class="user-avatar">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(session('supabase_user.full_name', 'U'), 0, 1)) }}</div>
                <div>
                    <div class="user-name">{{ session('supabase_user.full_name') }}</div>
                    <div class="user-role">{{ strtoupper($role ?? '') }}</div>
                </div>
            </div>
            <form action="{{ route('logout') }}" method="POST" id="logout-form">
                @csrf
                <button type="submit">Keluar</button>
            </form>
        </aside>

        <main class="sipelta-page">
            @yield('content')
        </main>
    </div>
</body>
</html>

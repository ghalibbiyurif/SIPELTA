<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SIPELTA | Panel OSIS')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="sipelta-body guru-app osis-app">
    <div class="guru-shell">
        <aside class="guru-sidebar">
            <a class="brand-box" href="/osis" aria-label="SIPELTA Dashboard OSIS">
                <span class="brand-mark">S</span>
                <span class="brand-text">
                    <span class="brand-name">SIPELTA</span>
                    <span class="brand-sub">SMAN 1 CILEUNYI</span>
                </span>
            </a>

            <nav class="guru-nav" aria-label="Menu utama OSIS">
                <span class="nav-label">Menu utama</span>
                <a href="/osis" @class(['guru-nav-item', 'active' => request()->query('page', 'dashboard') === 'dashboard'])>
                    <span class="nav-icon">▦</span><span>Dashboard</span>
                </a>
                <a href="/osis?page=periksa-kerapihan" @class(['guru-nav-item', 'active' => request()->query('page') === 'periksa-kerapihan'])>
                    <span class="nav-icon">♧</span><span>Periksa Kerapihan</span>
                </a>
                <a href="/osis?page=riwayat-laporan" @class(['guru-nav-item', 'active' => request()->query('page') === 'riwayat-laporan'])>
                    <span class="nav-icon">▤</span><span>Riwayat Laporan</span>
                </a>
            </nav>

            <a href="{{ route('login') }}" class="guru-sidebar-user" aria-label="Kembali ke halaman login untuk memilih peran">
                <span class="guru-profile-avatar">A</span>
                <span class="guru-sidebar-identity">
                    <strong>Aulia Rahma</strong>
                    <small>OSIS / KEDISIPLINAN</small>
                </span>
                <span aria-hidden="true">↪</span>
            </a>
        </aside>

        <div class="guru-workspace">
            <header class="guru-topbar">
                <div class="guru-breadcrumb">
                    <span>SIPELTA</span><span>›</span><span>Kedisiplinan</span><span>›</span><strong>Panel OSIS</strong>
                </div>
                <label class="guru-global-search">
                    <span aria-hidden="true">⌕</span>
                    <input type="search" placeholder="Cari siswa atau laporan..." data-table-search>
                </label>
                <button class="guru-icon-button" type="button" aria-label="Notifikasi" data-toast="Belum ada notifikasi baru.">♧<i></i></button>
                <div class="guru-profile"><strong>Aulia Rahma</strong><small>ANGGOTA OSIS</small></div>
                <span class="guru-profile-avatar">A</span>
            </header>

            <main class="guru-content">
                @yield('content')
            </main>
            <footer class="guru-footer">
                <span>SIPELTA © 2026 SMAN 1 Cileunyi. Sistem Informasi Penegakan Disiplin dan Tata Tertib.</span>
                <span>Panel OSIS · v2.4.0</span>
            </footer>
        </div>
    </div>
    <div class="guru-toast" role="status" aria-live="polite" data-toast-region></div>
</body>
</html>

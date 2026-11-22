@extends('layouts.sipelta')

@section('title', 'SIPELTA | Dashboard Admin')

@section('content')
    <div class="page-topbar">
        <div class="page-meta">
            <span class="eyebrow">SIPELTA / Administrasi / Dashboard</span>
            <h2>Selamat datang, {{ $user['full_name'] ?? 'Admin' }}</h2>
        </div>
        <div class="top-actions">
            <a class="ghost-btn" href="{{ route('admin.trends') }}">Lihat Tren</a>
            <a class="ghost-btn" href="{{ route('reports.export') }}">Export Laporan CSV</a>
        </div>
    </div>

    @if (session('status'))
        <div class="notice success">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="notice error">{{ $errors->first() }}</div>
    @endif

    <section class="stats-grid">
        <article class="stat-card highlight">
            <div class="stat-heading"><span class="label">Total Pelanggaran</span><span class="badge badge-blue">{{ number_format($totalReports) }}</span></div>
            <div class="stat-value">{{ number_format($totalReports) }}</div>
            <div class="stat-meta">Seluruh laporan dalam database</div>
        </article>
        <article class="stat-card">
            <div class="stat-heading"><span class="label">Keterlambatan Hari Ini</span><span class="badge badge-muted">{{ number_format($lateToday) }}</span></div>
            <div class="stat-value">{{ number_format($lateToday) }}</div>
            <div class="stat-meta">Kategori pelanggaran dengan nama mengandung “terlambat”</div>
        </article>
        <article class="stat-card">
            <div class="stat-heading"><span class="label">Barang Masih Disita</span><span class="badge badge-gold">{{ number_format($confiscatedCount) }}</span></div>
            <div class="stat-value">{{ number_format($confiscatedCount) }}</div>
            <div class="stat-meta">Belum dikembalikan atau dimusnahkan</div>
        </article>
        <article class="stat-card">
            <div class="stat-heading"><span class="label">Menunggu Verifikasi</span><span class="badge badge-red">{{ number_format($pendingCount) }}</span></div>
            <div class="stat-value">{{ number_format($pendingCount) }}</div>
            <div class="stat-meta">Laporan berstatus menunggu</div>
        </article>
    </section>

    <section class="chart-panel">
        <div class="panel-header">
            <div>
                <h3>Jumlah Laporan 6 Bulan Terakhir</h3>
                <small>Dihitung dari tanggal kejadian pada laporan</small>
            </div>
        </div>
        <div class="bar-list">
            @foreach ($months as $month)
                <div class="bar-item">
                    <span>{{ $month->label }}</span>
                    <div class="bar-track"><i style="width: {{ $month->count === 0 ? 0 : max(4, (int) round($month->count / $maxMonthlyCount * 100)) }}%"></i></div>
                    <strong>{{ number_format($month->count) }}</strong>
                </div>
            @endforeach
        </div>
    </section>

    <section class="dashboard-grid">
        <article class="mini-panel">
            <div class="mini-header"><h3>Kelas dengan Laporan Terbanyak</h3><span>Akumulasi laporan</span></div>
            @forelse ($topClasses as $class)
                <div class="bar-item">
                    <span>{{ $class->name }}</span>
                    <strong>{{ number_format($class->case_count) }} kasus</strong>
                </div>
            @empty
                <p>Belum ada data laporan kelas.</p>
            @endforelse
        </article>
        <article class="mini-panel">
            <div class="mini-header"><h3>Siswa dengan Poin Tertinggi</h3><span>Status terverifikasi</span></div>
            @forelse ($topStudents as $student)
                <div class="bar-item">
                    <span>{{ $student->full_name }} ({{ $student->class_name ?? '—' }})</span>
                    <strong>{{ number_format($student->total_points) }} poin</strong>
                </div>
            @empty
                <p>Belum ada data poin siswa terverifikasi.</p>
            @endforelse
        </article>
    </section>

    <section class="table-panel" id="riwayat">
        <div class="table-header">
            <h3>Laporan Pelanggaran Terbaru</h3>
            <div class="table-tools">
                <a class="primary-btn small" href="{{ route('reports.export') }}">Export Semua</a>
            </div>
        </div>
        <div class="table-scroll">
            <table>
                <thead>
                    <tr><th>Tanggal</th><th>Nama Siswa</th><th>Kelas</th><th>Kategori</th><th>Poin</th><th>Dicatat Oleh</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @forelse ($latestReports as $report)
                        <tr>
                            <td>{{ \Illuminate\Support\Carbon::parse($report->occurred_at)->format('d M Y H:i') }}</td>
                            <td>{{ $report->student_name }}<br><small>{{ $report->nis }}</small></td>
                            <td>{{ $report->class_name ?? '—' }}</td>
                            <td>{{ $report->category_name }}</td>
                            <td>{{ number_format($report->points) }}</td>
                            <td>{{ $report->reporter_name ?? '—' }}</td>
                            <td><span class="status {{ $report->status === 'terverifikasi' ? 'verified' : ($report->status === 'menunggu' ? 'pending' : 'rejected') }}">{{ ucfirst($report->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="7">Belum ada laporan pelanggaran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="activity-panel">
        <h3>Aktivitas Verifikasi</h3>
        <ul>
            @forelse ($activities as $activity)
                <li>
                    <span class="dot {{ $activity->action_type === 'terverifikasi' ? 'green' : 'red' }}"></span>
                    <span><strong>{{ $activity->actor_name ?? 'Pengguna' }}</strong> {{ ucfirst($activity->action_type) }} laporan {{ $activity->student_name }} pada {{ \Illuminate\Support\Carbon::parse($activity->action_at)->format('d M Y H:i') }}@if ($activity->notes) — {{ $activity->notes }}@endif</span>
                </li>
            @empty
                <li>Belum ada aktivitas verifikasi.</li>
            @endforelse
        </ul>
    </section>
@endsection

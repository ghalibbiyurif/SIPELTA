@extends('layouts.guru')

@section('title', 'SIPELTA | Riwayat Pelanggaran')

@section('content')
    <div class="guru-page-heading guru-heading-compact">
        <div><span class="guru-kicker">SIPELTA › KEDISIPLINAN › RIWAYAT PELANGGARAN</span><h1>Riwayat Pelanggaran Siswa</h1><p>Arsip catatan pelanggaran dan status tindak lanjut yang tersimpan di database.</p></div>
        <div class="guru-heading-actions"><a class="guru-button guru-button-light" href="{{ route('reports.export') }}">⇩ Ekspor Data</a></div>
    </div>

    <section class="guru-stat-grid guru-history-stats">
        <article class="guru-stat-card"><div class="guru-stat-title">Total Pelanggaran Terekam</div><strong>{{ number_format($totalReports) }} <small>Catatan</small></strong><p>Semua periode</p></article>
        <article class="guru-stat-card guru-stat-red"><div class="guru-stat-title">Akumulasi Poin Terverifikasi</div><strong>{{ number_format($verifiedPoints) }} <small>Poin</small></strong><p>Dari laporan terverifikasi</p></article>
        <article class="guru-stat-card"><div class="guru-stat-title">Kategori Terbanyak</div><strong class="guru-history-category">{{ $topViolationCategory->name ?? 'Belum ada data' }}</strong><div class="guru-progress"><span style="width: {{ $totalReports ? min(100, round(($topViolationCategory->report_count ?? 0) / $totalReports * 100)) : 0 }}%"></span></div></article>
    </section>

    <section class="guru-panel guru-history-filters">
        <label class="guru-inline-search">⌕ <input type="search" placeholder="Cari siswa, NIS, kategori, status, atau catatan..." data-table-search></label>
    </section>

    <section class="guru-panel guru-table-panel">
        <div class="guru-panel-heading"><div><h2>Data Pelanggaran <span class="guru-count-badge">{{ number_format($totalReports) }} Data</span></h2><p>Menampilkan paling banyak 100 catatan terbaru.</p></div><span class="guru-live-label">Data database</span></div>
        <div class="guru-table-wrap">
            <table class="guru-table guru-history-table" data-filter-table>
                <thead><tr><th>Waktu &amp; Tiket</th><th>Siswa &amp; Kelas</th><th>Pelanggaran</th><th>Poin</th><th>Petugas</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($reports as $report)
                        <tr>
                            <td>{{ \Illuminate\Support\Carbon::parse($report->occurred_at)->format('d M Y H:i') }}<small>#{{ $report->id }}</small></td>
                            <td><strong>{{ $report->student_name }}</strong><small>NIS: {{ $report->nis }} · {{ $report->class_name ?? '—' }}</small></td>
                            <td>{{ $report->category_name }}<small>{{ $report->description ?: '—' }}</small></td>
                            <td><span class="guru-point-badge">+{{ number_format($report->points) }}</span></td>
                            <td>{{ $report->reporter_name ?? '—' }}</td>
                            <td><span class="guru-status {{ $report->status === 'terverifikasi' ? 'guru-status-success' : ($report->status === 'menunggu' ? 'guru-status-warn' : 'guru-status-danger') }}">{{ ucfirst($report->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6">Belum ada laporan pelanggaran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

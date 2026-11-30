<div class="guru-page-heading guru-heading-compact">
    <div><span class="guru-kicker">ARSIP AKTIVITAS · TIM OSIS KEDISIPLINAN</span><h1>Riwayat Laporan Saya</h1><p>Daftar inspeksi yang dikirim dari akun ini beserta status tindak lanjut Guru BK.</p></div>
</div>

<section class="guru-stat-grid guru-history-stats osis-history-stats">
    <article class="guru-stat-card"><div class="guru-stat-title">Total Laporan Bulan Ini</div><strong class="guru-history-category">{{ number_format($monthlyCount) }} <small>Laporan</small></strong></article>
    <article class="guru-stat-card"><div class="guru-stat-title">Sudah Diverifikasi</div><strong class="guru-history-category">{{ number_format($verifiedCount) }} <small>Laporan</small></strong><p class="osis-history-foot osis-foot-success">Tinjauan Guru BK</p></article>
    <article class="guru-stat-card guru-stat-warning"><div class="guru-stat-title">Dalam Proses</div><strong class="guru-history-category">{{ number_format($pendingCount) }} <small>Laporan</small></strong><p class="osis-history-foot osis-foot-warning">Menunggu tinjauan</p></article>
</section>

<section class="guru-panel guru-history-filters osis-history-filter-panel">
    <div class="guru-filter-footer">
        <span>STATUS LAPORAN</span>
        <div class="guru-tabs osis-history-tabs">
            <button type="button" class="active" data-filter-status="semua">Semua</button>
            <button type="button" data-filter-status="menunggu">Menunggu <span>{{ number_format($pendingCount) }}</span></button>
            <button type="button" data-filter-status="terverifikasi">Terverifikasi <span>{{ number_format($verifiedCount) }}</span></button>
            <button type="button" data-filter-status="ditolak">Ditolak <span>{{ number_format($rejectedCount) }}</span></button>
        </div>
    </div>
</section>

<section class="guru-panel guru-table-panel">
    <div class="guru-panel-heading"><div><h2>Daftar Riwayat Pemeriksaan</h2><p>Menampilkan paling banyak 20 inspeksi terbaru milik akun ini.</p></div><span class="guru-count-badge">{{ $inspections->count() }}</span></div>
    <div class="guru-filter-panel"><label class="guru-inline-search">⌕ <input type="search" placeholder="Cari nama, NIS, lokasi, atau catatan..." data-table-search></label></div>
    <div class="guru-table-wrap">
        <table class="guru-table" data-filter-table>
            <thead><tr><th>Tanggal &amp; Lokasi</th><th>Siswa</th><th>Jenis Temuan</th><th>Bukti</th><th>Status</th><th>Poin</th></tr></thead>
            <tbody>
                @forelse ($inspections as $inspection)
                    @php($inspectionFindings = $findings->get($inspection->id, collect()))
                    @php($inspectionEvidence = $evidence->get($inspection->id, collect()))
                    <tr data-report-status="{{ $inspection->status }}">
                        <td>{{ \Illuminate\Support\Carbon::parse($inspection->occurred_at)->format('d M Y H:i') }}<small>{{ $inspection->location ?: 'Lokasi tidak dicatat' }}</small></td>
                        <td><strong>{{ $inspection->student_name }}</strong><small>{{ $inspection->class_name ?? '—' }} · NIS {{ $inspection->nis }}</small></td>
                        <td>@forelse ($inspectionFindings->where('is_compliant', false) as $finding)<span class="finding-chip">{{ $finding->criterion_label }}</span>@empty<span>Semua kriteria sesuai</span>@endforelse</td>
                        <td>@forelse ($inspectionEvidence as $photo)<a class="evidence-link" href="{{ route('inspection-evidence.show', $photo->id) }}" target="_blank" rel="noopener">{{ $photo->original_name }}</a>@empty—@endforelse</td>
                        <td><span class="guru-status {{ $inspection->status === 'terverifikasi' ? 'guru-status-success' : ($inspection->status === 'menunggu' ? 'guru-status-warn' : 'guru-status-danger') }}">{{ ucfirst($inspection->status) }}</span></td>
                        <td>{{ number_format($inspection->points_awarded ?? 0) }}</td>
                    </tr>
                    @if ($inspection->notes || $inspectionFindings->contains(fn ($finding) => filled($finding->details)))
                        <tr class="inspection-notes-row"><td colspan="6">@if ($inspection->notes)<strong>Catatan:</strong> {{ $inspection->notes }} @endif @foreach ($inspectionFindings->where('is_compliant', false) as $finding) @if ($finding->details)<span>{{ $finding->criterion_label }}: {{ $finding->details }}</span>@endif @endforeach</td></tr>
                    @endif
                @empty
                    <tr><td colspan="6">Belum ada riwayat laporan untuk akun ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

@extends('layouts.guru')

@section('title', 'SIPELTA | Verifikasi Laporan')

@section('content')
    <div class="guru-page-heading guru-heading-compact">
        <div><span class="guru-kicker">KEDISIPLINAN · LAPORAN SISWA</span><h1>Verifikasi Laporan Kerapihan &amp; Tata Tertib</h1><p>Tinjau laporan yang tersimpan di database sebelum menetapkan status tindak lanjut.</p></div>
        <a class="guru-button guru-button-light" href="{{ route('reports.export') }}">⇩ Ekspor Rekap Laporan</a>
    </div>
    @if (session('status'))<div class="notice success">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="notice error">{{ $errors->first() }}</div>@endif

    <section class="guru-panel guru-verification-toolbar">
        <div class="guru-tabs" role="tablist" aria-label="Status laporan">
            <button class="active" type="button" data-filter-status="menunggu">Menunggu <span>{{ $reportStatusCounts['menunggu'] ?? 0 }}</span></button>
            <button type="button" data-filter-status="terverifikasi">Terverifikasi <span>{{ $reportStatusCounts['terverifikasi'] ?? 0 }}</span></button>
            <button type="button" data-filter-status="ditolak">Ditolak <span>{{ $reportStatusCounts['ditolak'] ?? 0 }}</span></button>
            <button type="button" data-filter-status="semua">Semua <span>{{ array_sum($reportStatusCounts ?? []) }}</span></button>
        </div>
    </section>

    <section class="guru-panel guru-filter-panel">
        <label class="guru-inline-search">⌕ <input type="search" placeholder="Cari nama, NIS, kategori, atau catatan..." data-table-search></label>
    </section>

    <section class="guru-panel guru-table-panel">
        <div class="guru-panel-heading"><div><h2>Daftar Laporan</h2><p>Urutan berdasarkan waktu kejadian terbaru.</p></div><span class="guru-count-badge">{{ $reports->count() }}</span></div>
        <div class="guru-table-wrap">
            <table class="guru-table guru-queue-table" data-filter-table>
                <thead><tr><th>Waktu</th><th>Siswa</th><th>Pelapor</th><th>Kategori &amp; Temuan</th><th>Bukti</th><th>Status / Tindakan</th></tr></thead>
                <tbody>
                    @forelse ($reports as $report)
                        @php($reportFindings = $report->inspection_id ? $inspectionFindings->get($report->inspection_id, collect()) : collect())
                        @php($reportEvidence = $report->inspection_id ? $inspectionEvidence->get($report->inspection_id, collect()) : collect())
                        <tr data-report-status="{{ $report->status }}">
                            <td>{{ \Illuminate\Support\Carbon::parse($report->occurred_at)->format('d M Y H:i') }}<small>#{{ $report->id }}</small></td>
                            <td><strong>{{ $report->student_name }}</strong><small>{{ $report->class_name ?? '—' }} · NIS {{ $report->nis }}</small></td>
                            <td>{{ $report->reporter_name ?? '—' }}</td>
                            <td><strong>{{ $report->category_name }}</strong><small>{{ $report->description ?: '—' }}</small>
                                @foreach ($reportFindings->where('is_compliant', false) as $finding)<small>{{ $finding->criterion_label }}@if ($finding->details): {{ $finding->details }}@endif</small>@endforeach
                                <span class="guru-point-badge">+{{ number_format($report->points) }} poin</span>
                            </td>
                            <td>
                                @forelse ($reportEvidence as $photo)
                                    <a class="guru-text-button" href="{{ route('inspection-evidence.show', $photo->id) }}" target="_blank" rel="noopener">{{ $photo->original_name }}</a>
                                @empty
                                    —
                                @endforelse
                            </td>
                            <td>
                                <span class="guru-status {{ $report->status === 'terverifikasi' ? 'guru-status-success' : ($report->status === 'menunggu' ? 'guru-status-warn' : 'guru-status-danger') }}">{{ ucfirst($report->status) }}</span>
                                @if ($report->status === 'menunggu')
                                    <form method="POST" action="{{ route('reports.verify', $report->id) }}" class="guru-review-action-form">
                                        @csrf @method('PATCH')
                                        <label class="sr-only" for="review-note-{{ $report->id }}">Catatan tindak lanjut</label>
                                        <textarea id="review-note-{{ $report->id }}" name="notes" rows="2" maxlength="5000" placeholder="Catatan tindak lanjut (opsional)"></textarea>
                                        <button class="guru-button guru-button-primary" type="submit" name="status" value="terverifikasi">✓ Verifikasi</button>
                                        <button class="guru-button guru-button-danger" type="submit" name="status" value="ditolak">Tolak</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">Belum ada laporan pelanggaran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

@extends('layouts.guru')

@section('title', 'SIPELTA | Catat Keterlambatan')

@section('content')
    <div class="guru-page-heading guru-heading-compact"><div><span class="guru-kicker">PIKET GERBANG BARAT · SHIFT PAGI</span><h1>Catat Keterlambatan Siswa</h1><p>Catatan keterlambatan tersimpan sebagai laporan dan dapat ditinjau melalui antrean verifikasi.</p></div><span class="guru-soft-badge">Batas toleransi masuk 07:00 WIB</span></div>
    @if (session('status'))<div class="notice success">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="notice error">{{ $errors->first() }}</div>@endif
    <div class="guru-record-layout">
        <section class="guru-panel">
            <div class="guru-panel-heading"><div><h2>Formulir Pencatatan Keterlambatan</h2><p>Data akan tersimpan pada database SIPELTA.</p></div></div>
            <form method="POST" action="{{ route('reports.store') }}" class="guru-form">
                @csrf
                <fieldset class="guru-form-section"><legend>1 · Data Siswa</legend><label for="late-student">Pilih siswa aktif</label><select id="late-student" name="student_id" required><option value="">Pilih siswa</option>@foreach ($students as $student)<option value="{{ $student->id }}" @selected(old('student_id') == $student->id)>{{ $student->full_name }} — {{ $student->nis }}</option>@endforeach</select></fieldset>
                <fieldset class="guru-form-section"><legend>2 · Detail Keterlambatan</legend><div class="guru-form-grid">
                    <div class="guru-form-full"><label for="late-category">Kategori pelanggaran</label><select id="late-category" name="category_id" required><option value="">Pilih kategori keterlambatan</option>@foreach ($lateCategories as $category)<option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }} ({{ $category->points }} poin)</option>@endforeach</select></div>
                    <div><label for="late-time">Tanggal dan waktu datang</label><input id="late-time" name="occurred_at" type="datetime-local" value="{{ old('occurred_at', now()->format('Y-m-d\TH:i')) }}" required></div>
                    <div class="guru-form-full"><label for="late-notes">Alasan / catatan keterlambatan</label><textarea id="late-notes" name="description" rows="3" maxlength="5000" placeholder="Jelaskan alasan atau catatan petugas...">{{ old('description') }}</textarea></div>
                </div></fieldset>
                @if ($lateCategories->isEmpty())<p class="guru-info-callout">Belum ada kategori pelanggaran aktif dengan nama yang memuat “terlambat”. Admin perlu menambahkannya di Data Master.</p>@endif
                <div class="guru-form-actions"><button class="guru-button guru-button-light" type="reset">Reset Formulir</button><button class="guru-button guru-button-primary" type="submit" @disabled($lateCategories->isEmpty())>Simpan Catatan</button></div>
            </form>
        </section>
        <aside class="guru-panel"><div class="guru-panel-heading"><div><h2>Keterlambatan Terbaru</h2><p>{{ $recentLateReports->count() }} catatan dari database</p></div></div><div class="guru-late-list">
            @forelse ($recentLateReports->take(8) as $report)<div><time>{{ \Illuminate\Support\Carbon::parse($report->occurred_at)->format('H:i') }}</time><strong>{{ $report->student_name }} <small>{{ $report->class_name ?? '—' }}</small></strong><span>{{ ucfirst($report->status) }}</span></div>
            @empty<p>Belum ada catatan keterlambatan.</p>@endforelse
        </div></aside>
    </div>
    <section class="guru-panel guru-table-panel"><div class="guru-panel-heading"><div><h2>Riwayat Keterlambatan</h2><p>Laporan dengan kategori keterlambatan yang tersimpan di database.</p></div></div><div class="guru-table-wrap"><table class="guru-table" data-filter-table><thead><tr><th>Tanggal &amp; Waktu</th><th>Siswa</th><th>Kelas</th><th>Catatan</th><th>Status</th><th>Dicatat Oleh</th></tr></thead><tbody>@forelse ($recentLateReports as $report)<tr><td>{{ \Illuminate\Support\Carbon::parse($report->occurred_at)->format('d M Y H:i') }}</td><td><strong>{{ $report->student_name }}</strong><small>NIS: {{ $report->nis }}</small></td><td>{{ $report->class_name ?? '—' }}</td><td>{{ $report->description ?: '—' }}</td><td><span class="guru-status {{ $report->status === 'terverifikasi' ? 'guru-status-success' : ($report->status === 'menunggu' ? 'guru-status-warn' : 'guru-status-danger') }}">{{ ucfirst($report->status) }}</span></td><td>{{ $report->reporter_name ?? '—' }}</td></tr>@empty<tr><td colspan="6">Belum ada catatan keterlambatan.</td></tr>@endforelse</tbody></table></div></section>
@endsection

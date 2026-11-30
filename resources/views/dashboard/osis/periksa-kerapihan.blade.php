<div class="guru-page-heading guru-heading-compact">
    <div><span class="guru-kicker">TIM OSIS KEDISIPLINAN · PEMERIKSAAN LAPANGAN</span><h1>Periksa Kerapihan Siswa</h1><p>Catat hasil pemeriksaan atribut dan kirim temuan ke Guru BK untuk diverifikasi.</p></div>
    <span class="guru-soft-badge">▣ Pemeriksaan lapangan</span>
</div>

<section class="guru-stat-grid guru-stat-grid-three osis-inspection-stats">
    <article class="guru-stat-card"><div class="guru-stat-title">Sudah Diperiksa Hari Ini</div><strong>{{ number_format($todayCount ?? 0) }} <small>Siswa</small></strong></article>
    <article class="guru-stat-card guru-stat-warning"><div class="guru-stat-title">Temuan Hari Ini</div><strong>{{ number_format($todayFindings ?? 0) }} <small>Temuan</small></strong></article>
    <article class="guru-stat-card"><div class="guru-stat-title">Menunggu Tinjauan</div><strong>{{ number_format($pendingCount ?? 0) }} <small>Laporan</small></strong></article>
</section>

<section class="guru-panel osis-check-form-panel" id="form-pemeriksaan">
    <div class="guru-panel-heading"><div><h2>Formulir Hasil Pemeriksaan Kerapihan</h2><p>Lengkapi identitas dan kondisi setiap atribut. Data disimpan sebagai inspeksi.</p></div></div>
    <form method="POST" action="{{ route('inspections.store') }}" class="guru-form" enctype="multipart/form-data">
        @csrf
        <div class="guru-form-grid">
            <div class="guru-form-full"><label for="inspection-student">Siswa</label><select id="inspection-student" name="student_id" required><option value="">Pilih siswa</option>@foreach ($students as $student)<option value="{{ $student->id }}" @selected(old('student_id') == $student->id)>{{ $student->full_name }} — {{ $student->nis }}</option>@endforeach</select></div>
            <div class="guru-form-full"><label for="inspection-category">Kategori poin untuk setiap temuan</label><select id="inspection-category" name="category_id" required><option value="">Pilih kategori</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }} ({{ $category->points }} poin per temuan)</option>@endforeach</select></div>
            <div><label for="inspection-time">Waktu pemeriksaan</label><input id="inspection-time" name="occurred_at" type="datetime-local" value="{{ old('occurred_at', now()->format('Y-m-d\TH:i')) }}" required></div>
            <div><label for="inspection-location">Lokasi</label><input id="inspection-location" name="location" value="{{ old('location') }}" maxlength="255" placeholder="Contoh: Gerbang Barat"></div>
        </div>
        <fieldset class="osis-check-grid">
            <legend>Checklist kerapihan &amp; atribut</legend>
            @foreach ($checklist as $key => $label)
                <div class="osis-check-item">
                    <strong>{{ $label }}</strong>
                    <label><input type="radio" name="findings[{{ $key }}]" value="sesuai" @checked(old("findings.{$key}", 'sesuai') === 'sesuai') required> <span>Sesuai</span></label>
                    <label><input type="radio" name="findings[{{ $key }}]" value="tidak_sesuai" @checked(old("findings.{$key}") === 'tidak_sesuai')> <span>Tidak sesuai</span></label>
                    <input name="finding_notes[{{ $key }}]" value="{{ old("finding_notes.{$key}") }}" maxlength="1000" placeholder="Catatan temuan (opsional)">
                </div>
            @endforeach
        </fieldset>
        <div class="osis-form-bottom">
            <div class="osis-upload-field"><label for="osis-evidence">Lampiran bukti foto <small>(opsional, maksimal 3 foto; JPG, PNG, WebP maks. 5 MB/foto)</small></label><input id="osis-evidence" name="evidence[]" type="file" accept="image/jpeg,image/png,image/webp" capture="environment" multiple></div>
            <div class="osis-notes-field"><label for="osis-notes">Catatan pemeriksaan</label><textarea id="osis-notes" name="notes" rows="3" maxlength="5000" placeholder="Catatan faktual pemeriksaan...">{{ old('notes') }}</textarea></div>
        </div>
        <div class="guru-form-actions"><button class="guru-button guru-button-light" type="reset">Reset Formulir</button><button class="guru-button guru-button-primary" type="submit" @disabled($students->isEmpty() || $categories->isEmpty())>▣ Kirim Hasil Pemeriksaan</button></div>
    </form>
</section>

<section class="guru-panel guru-table-panel" style="margin-top:24px">
    <div class="guru-panel-heading"><div><h2>Riwayat Pemeriksaan Saya</h2><p>Inspeksi yang dikirim dari akun ini.</p></div><span class="guru-count-badge">{{ $inspections->count() }}</span></div>
    <div class="guru-table-wrap">
        <table class="guru-table" data-filter-table>
            <thead><tr><th>Waktu &amp; Lokasi</th><th>Siswa</th><th>Temuan</th><th>Bukti</th><th>Status</th><th>Poin</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($inspections as $inspection)
                    @php($inspectionFindings = $findings->get($inspection->id, collect()))
                    @php($inspectionEvidence = $evidence->get($inspection->id, collect()))
                    <tr>
                        <td>{{ \Illuminate\Support\Carbon::parse($inspection->occurred_at)->format('d M Y H:i') }}<small>{{ $inspection->location ?: 'Lokasi tidak dicatat' }}</small></td>
                        <td><strong>{{ $inspection->student_name }}</strong><small>{{ $inspection->class_name ?? '—' }} · NIS {{ $inspection->nis }}</small></td>
                        <td>@forelse ($inspectionFindings->where('is_compliant', false) as $finding)<span class="finding-chip">{{ $finding->criterion_label }}</span>@empty<span>Semua kriteria sesuai</span>@endforelse</td>
                        <td>@forelse ($inspectionEvidence as $photo)<a class="evidence-link" href="{{ route('inspection-evidence.show', $photo->id) }}" target="_blank" rel="noopener">{{ $photo->original_name }}</a>@empty—@endforelse</td>
                        <td><span class="guru-status {{ $inspection->status === 'terverifikasi' ? 'guru-status-success' : ($inspection->status === 'menunggu' ? 'guru-status-warn' : 'guru-status-danger') }}">{{ ucfirst($inspection->status) }}</span></td>
                        <td>{{ number_format($inspection->points_awarded ?? 0) }}</td>
                        <td>
                            @if ($inspection->status === 'menunggu')
                                <details><summary class="guru-text-button">Ubah</summary>
                                    <form method="POST" action="{{ route('inspections.update', $inspection->id) }}" class="guru-inline-edit-form">
                                        @csrf @method('PUT')
                                        <label for="inspection-time-{{ $inspection->id }}">Waktu</label><input id="inspection-time-{{ $inspection->id }}" name="occurred_at" type="datetime-local" value="{{ \Illuminate\Support\Carbon::parse($inspection->occurred_at)->format('Y-m-d\TH:i') }}" required>
                                        <label for="inspection-location-{{ $inspection->id }}">Lokasi</label><input id="inspection-location-{{ $inspection->id }}" name="location" value="{{ $inspection->location }}" maxlength="255">
                                        <label for="inspection-notes-{{ $inspection->id }}">Catatan</label><textarea id="inspection-notes-{{ $inspection->id }}" name="notes" rows="2" maxlength="5000">{{ $inspection->notes }}</textarea>
                                        <button class="guru-button guru-button-primary" type="submit">Simpan perubahan</button>
                                    </form>
                                </details>
                            @else
                                <span>—</span>
                            @endif
                        </td>
                    </tr>
                    @if ($inspection->notes || $inspectionFindings->contains(fn ($finding) => filled($finding->details)))
                        <tr class="inspection-notes-row"><td colspan="7">@if ($inspection->notes)<strong>Catatan:</strong> {{ $inspection->notes }} @endif @foreach ($inspectionFindings->where('is_compliant', false) as $finding) @if ($finding->details)<span>{{ $finding->criterion_label }}: {{ $finding->details }}</span>@endif @endforeach</td></tr>
                    @endif
                @empty
                    <tr><td colspan="7">Belum ada riwayat pemeriksaan untuk akun ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

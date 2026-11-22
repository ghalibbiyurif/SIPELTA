@php
    $osisPage = request()->query('page', 'dashboard');
@endphp

@extends('layouts.osis')

@section('title', 'SIPELTA | Dashboard OSIS')

@section('content')
    <div class="guru-page-heading">
        <div>
            <div class="guru-date-line"><span>{{ now()->translatedFormat('l, d F Y') }}</span><span>Tahun Ajaran {{ now()->format('Y') }}/{{ now()->addYear()->format('Y') }}</span></div>
            <h1>Dashboard OSIS</h1>
            <p>Halo, {{ session('supabase_user.full_name', 'Aulia Rahma') }} · Tim Kedisiplinan Siswa</p>
        </div>
        <span class="osis-online-badge"><i></i> Petugas aktif</span>
    </div>

    @if (session('status'))
        <div class="notice success">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="notice error">{{ $errors->first() }}</div>
    @endif

    @if ($osisPage === 'periksa-kerapihan')
        @include('dashboard.osis.periksa-kerapihan')
    @elseif ($osisPage === 'riwayat-laporan')
        @include('dashboard.osis.riwayat-laporan')
    @else
        <section class="guru-stat-grid osis-stat-grid">
            <article class="guru-stat-card osis-stat-card">
                <div class="guru-stat-title">Laporan Saya Bulan Ini <span class="osis-stat-symbol">▤</span></div>
                <strong>{{ number_format($monthlyCount ?? 24) }} <small>Laporan</small></strong>
                <p class="osis-stat-foot"><span>↗</span> Selama bulan ini</p>
            </article>
            <article class="guru-stat-card osis-stat-card osis-stat-blue">
                <div class="guru-stat-title">Terverifikasi <span class="osis-stat-symbol">✓</span></div>
                <strong>{{ number_format($verifiedCount ?? 17) }} <small>Laporan</small></strong>
                <p class="osis-stat-foot">Sudah ditinjau Guru BK</p>
            </article>
            <article class="guru-stat-card osis-stat-card osis-stat-amber">
                <div class="guru-stat-title">Menunggu Tinjauan <span class="osis-stat-symbol">◷</span></div>
                <strong>{{ number_format($pendingCount ?? 4) }} <small>Laporan</small></strong>
                <p class="osis-stat-foot">Dalam antrean verifikasi</p>
            </article>
            <article class="guru-stat-card osis-stat-card osis-stat-red">
                <div class="guru-stat-title">Ditolak / Perlu Revisi <span class="osis-stat-symbol">!</span></div>
                <strong>{{ number_format($rejectedCount ?? 3) }} <small>Laporan</small></strong>
                <p class="osis-stat-foot">Periksa catatan guru</p>
            </article>
        </section>

        <section class="dashboard-grid inspection-layout" style="margin-top: 20px;">
            <article class="panel-box" id="form-inspeksi">
                <div class="panel-header"><div><h3>Identitas &amp; Checklist Pemeriksaan</h3><small>Temuan tidak sesuai akan dikirim untuk verifikasi.</small></div></div>
                <form method="POST" action="{{ route('inspections.store') }}" class="data-form" enctype="multipart/form-data">
                    @csrf
                    <label for="inspection-student">Siswa</label>
                    <select id="inspection-student" name="student_id" required>
                        <option value="">Pilih siswa</option>
                        @foreach ($students as $student)
                            <option value="{{ $student->id }}" @selected(old('student_id') == $student->id)>{{ $student->full_name }} — {{ $student->nis }}</option>
                        @endforeach
                    </select>

                    <label for="inspection-category">Kategori poin untuk setiap temuan</label>
                    <select id="inspection-category" name="category_id" required>
                        <option value="">Pilih kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }} ({{ $category->points }} poin per temuan)</option>
                        @endforeach
                    </select>

                    <div class="form-grid">
                        <div><label for="inspection-time">Waktu pemeriksaan</label><input id="inspection-time" name="occurred_at" type="datetime-local" value="{{ old('occurred_at', now()->format('Y-m-d\TH:i')) }}" required></div>
                        <div><label for="inspection-location">Lokasi</label><input id="inspection-location" name="location" value="{{ old('location') }}" maxlength="255" placeholder="Contoh: Gerbang Barat"></div>
                    </div>

                    <fieldset class="checklist-fieldset">
                        <legend>Checklist kerapihan &amp; atribut</legend>
                        @foreach ($checklist as $key => $label)
                            <div class="checklist-row">
                                <strong>{{ $label }}</strong>
                                <select name="findings[{{ $key }}]" aria-label="Status {{ $label }}" required>
                                    <option value="sesuai" @selected(old("findings.{$key}", 'sesuai') === 'sesuai')>Sesuai</option>
                                    <option value="tidak_sesuai" @selected(old("findings.{$key}") === 'tidak_sesuai')>Tidak sesuai</option>
                                </select>
                                <input name="finding_notes[{{ $key }}]" value="{{ old("finding_notes.{$key}") }}" maxlength="1000" placeholder="Catatan temuan (opsional)">
                            </div>
                        @endforeach
                    </fieldset>

                    <label for="inspection-notes">Catatan pemeriksa</label>
                    <textarea id="inspection-notes" name="notes" rows="3" maxlength="5000">{{ old('notes') }}</textarea>
                    <label for="inspection-evidence">Bukti foto (opsional, maksimal 3 foto; JPG, PNG, atau WebP, maks. 5 MB/foto)</label>
                    <input id="inspection-evidence" name="evidence[]" type="file" accept="image/jpeg,image/png,image/webp" capture="environment" multiple>
                    <button class="primary-btn small" type="submit">Kirim Laporan Kerapihan</button>
                </form>
            </article>

            <aside class="panel-box inspection-guidance">
                <h3>Panduan Pemeriksaan OSIS</h3>
                <ol>
                    <li>Bersikap sopan dan tidak melakukan konfrontasi.</li>
                    <li>Catat temuan faktual, bukan asumsi.</li>
                    <li>Ambil foto hanya untuk bukti atribut yang relevan.</li>
                    <li>Laporan temuan masuk ke guru untuk verifikasi.</li>
                </ol>
            </aside>
        </section>

        <section class="table-panel" id="riwayat-saya" style="margin-top: 24px;">
            <div class="table-header"><div><h3>Riwayat Laporan Saya</h3><small>Hanya laporan yang dikirim oleh akun Anda.</small></div></div>
            <div class="table-scroll">
                <table>
                    <thead><tr><th>Waktu</th><th>Siswa</th><th>Kelas</th><th>Temuan</th><th>Bukti</th><th>Status</th><th>Poin</th></tr></thead>
                    <tbody>
                        @forelse ($inspections as $inspection)
                            @php($inspectionFindings = $findings->get($inspection->id, collect()))
                            @php($inspectionEvidence = $evidence->get($inspection->id, collect()))
                            <tr>
                                <td>{{ \Illuminate\Support\Carbon::parse($inspection->occurred_at)->format('d M Y H:i') }}</td>
                                <td>{{ $inspection->student_name }}<br><small>NIS: {{ $inspection->nis }}</small></td>
                                <td>{{ $inspection->class_name ?? '—' }}</td>
                                <td>
                                    @foreach ($inspectionFindings->where('is_compliant', false) as $finding)
                                        <span class="finding-chip">{{ $finding->criterion_label }}</span>
                                    @endforeach
                                    @if ($inspectionFindings->where('is_compliant', false)->isEmpty())
                                        <span>Semua kriteria sesuai</span>
                                    @endif
                                </td>
                                <td>
                                    @foreach ($inspectionEvidence as $photo)
                                        <a class="evidence-link" href="{{ route('inspection-evidence.show', $photo->id) }}" target="_blank" rel="noopener">{{ $photo->original_name }}</a>
                                    @endforeach
                                    @if ($inspectionEvidence->isEmpty()) — @endif
                                </td>
                                <td><span class="status {{ $inspection->status === 'terverifikasi' ? 'verified' : ($inspection->status === 'menunggu' ? 'pending' : 'rejected') }}">{{ ucfirst($inspection->status) }}</span></td>
                                <td>{{ number_format($inspection->points_awarded ?? 0) }}</td>
                            </tr>
                            @if ($inspection->notes || $inspectionFindings->contains(fn ($finding) => filled($finding->details)))
                                <tr class="inspection-notes-row"><td colspan="7">
                                    @if ($inspection->notes)<strong>Catatan:</strong> {{ $inspection->notes }} @endif
                                    @foreach ($inspectionFindings->where('is_compliant', false) as $finding)
                                        @if ($finding->details)<span>{{ $finding->criterion_label }}: {{ $finding->details }}</span>@endif
                                    @endforeach
                                </td></tr>
                            @endif
                        @empty
                            <tr><td colspan="7">Belum ada laporan inspeksi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection

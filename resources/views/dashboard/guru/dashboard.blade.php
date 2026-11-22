@extends('layouts.guru')

@section('title', 'SIPELTA | Dashboard Guru')

@section('content')
    <div class="guru-page-heading">
        <div>
            <div class="guru-date-line"><span>{{ now()->translatedFormat('l, d F Y') }}</span><span>Tahun Ajaran {{ now()->format('Y') }}/{{ now()->addYear()->format('Y') }} Genap</span></div>
            <h1>Selamat datang, {{ session('supabase_user.full_name', 'Bu Rina Marlina, S.Pd.') }}</h1>
            <p>Guru Bimbingan Konseling &amp; Koordinator Tim Tata Tertib Harian</p>
        </div>
        <div class="guru-duty-card"><span class="guru-icon-tile">▣</span><div><small>STATUS TUGAS AKTIF</small><strong>Piket Shift Pagi (06:45 - 12:30 WIB)</strong></div><div><small>POS PENGAWASAN</small><strong>Gerbang Barat &amp; Lobi BK</strong></div></div>
    </div>

    @if (session('status'))
        <div class="notice success" style="margin-bottom: 16px; padding: 12px 16px; border-radius: 8px; background: #e6f6ee; color: #166534;">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="notice error" style="margin-bottom: 16px; padding: 12px 16px; border-radius: 8px; background: #fef2f2; color: #991b1b;">{{ $errors->first() }}</div>
    @endif

    <section class="guru-stat-grid">
        <article class="guru-stat-card"><div class="guru-stat-title">Keterlambatan Hari Ini <span>◷</span></div><strong>{{ number_format($lateToday ?? 14) }} <small>Siswa</small></strong></article>
        <article class="guru-stat-card"><div class="guru-stat-title">Pemeriksaan Barang Hari Ini <span>▤</span></div><strong>{{ number_format($itemsToday ?? 6) }} <small>Siswa</small></strong></article>
        <article class="guru-stat-card guru-stat-warning"><div class="guru-stat-title">Prioritas Tindakan <span>!</span></div><strong>{{ number_format($pendingReports ?? 5) }} <small>Laporan Temuan</small></strong></article>
        <article class="guru-stat-card"><div class="guru-stat-title">Barang Sitaan Belum Diambil <span>♙</span></div><strong>{{ number_format($itemsHeld ?? 8) }} <small>Barang</small></strong></article>
    </section>

    <div class="guru-section-heading"><h2>Aksi Cepat Guru Piket</h2><span>Operasi cepat penegakan tata tertib</span></div>
    <section class="guru-action-grid">
        <a class="guru-action-card" href="{{ route('guru.page', 'catat-keterlambatan') }}"><span class="guru-icon-tile">◷</span><h3>Catat Keterlambatan</h3><p>Input keterlambatan siswa di gerbang secara instan lewat NISN atau nama lengkap.</p><strong>Buka Formulir →</strong></a>
        <a class="guru-action-card" href="{{ route('guru.page', 'periksa-barang') }}"><span class="guru-icon-tile">⚒</span><h3>Periksa Barang Bawaan</h3><p>Pencatatan sitaan smartphone saat KBM, rokok elektrik, atau atribut non-standar.</p><strong>Mulai Pemeriksaan →</strong></a>
        <a class="guru-action-card guru-action-alert" href="{{ route('guru.page', 'verifikasi-laporan') }}"><span class="guru-icon-tile">♢</span><h3>Verifikasi Laporan</h3><p>Validasi laporan temuan dari tim OSIS sebelum masuk perhitungan poin resmi BK.</p><strong>Tinjau Laporan ({{ number_format($pendingReports ?? 5) }}) →</strong></a>
    </section>

    <section class="guru-dashboard-columns">
        <article class="guru-panel">
            <div class="guru-panel-heading"><div><h2>Laporan Menunggu Verifikasi</h2><p>Harap tinjau bukti foto dan tentukan status penanganan poin tertib.</p></div><a class="guru-button guru-button-primary" href="{{ route('guru.page', 'verifikasi-laporan') }}">☷ Verifikasi Semua</a></div>
            <div class="guru-table-wrap">
                <table class="guru-table" data-filter-table>
                    <thead><tr><th>Waktu</th><th>Pelapor</th><th>Siswa Terlapor</th><th>Kelas</th><th>Jenis Pelanggaran</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @forelse ($reports ?? [] as $report)
                            <tr>
                                <td>{{ \Illuminate\Support\Carbon::parse($report->occurred_at)->format('H:i') }}</td>
                                <td>{{ $report->reporter_name ?? 'Petugas' }}</td>
                                <td>{{ $report->student_name }}</td>
                                <td>{{ $report->class_name ?? '—' }}</td>
                                <td>
                                    {{ $report->category_name }}
                                    @if ($report->inspection_id)
                                        <ul style="margin: 4px 0 0; padding-left: 16px; font-size: 0.72rem;">
                                            @foreach ($inspectionFindings->get($report->inspection_id, collect())->where('is_compliant', false) as $finding)
                                                <li>{{ $finding->criterion_label }}@if ($finding->details): {{ $finding->details }}@endif</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('reports.verify', $report->id) }}" style="display: inline-flex; gap: 4px;">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="terverifikasi">
                                        <button class="guru-button guru-button-primary" type="submit" style="padding: 4px 8px; font-size: 0.7rem;">Verifikasi</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td>07:15</td><td>Kevin Pratama <small>OSIS Kedisiplinan</small></td><td>Rizki Pratama</td><td>XI IPA 2</td><td>Seragam tidak rapi</td><td><button class="guru-text-button" data-toast="Bukti laporan Rizki Pratama siap ditinjau.">Lihat</button></td></tr>
                            <tr><td>07:22</td><td>Aulia Rahma <small>OSIS Kedisiplinan</small></td><td>Dimas Aditya</td><td>XI IPS 1</td><td>Tidak memakai dasi</td><td><button class="guru-text-button" data-toast="Bukti laporan Dimas Aditya siap ditinjau.">Lihat</button></td></tr>
                            <tr><td>07:35</td><td>Siti Rahma <small>OSIS Kedisiplinan</small></td><td>Nadia Putri Lestari</td><td>X-1</td><td>Kaos kaki pendek</td><td><button class="guru-text-button" data-toast="Bukti laporan Nadia Putri Lestari siap ditinjau.">Lihat</button></td></tr>
                            <tr><td>08:10</td><td>Budi Santoso <small>Guru Piket</small></td><td>Aldi Firmansyah</td><td>X-3</td><td>Barang bawaan</td><td><button class="guru-text-button" data-toast="Bukti laporan Aldi Firmansyah siap ditinjau.">Lihat</button></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <a class="guru-panel-link" href="{{ route('guru.page', 'verifikasi-laporan') }}">Buka antrean lengkap →</a>
        </article>
        <aside class="guru-panel guru-activity-panel">
            <div class="guru-panel-heading"><h2>◷ Aktivitas Saya Hari Ini</h2><span class="guru-live-dot"></span></div>
            <ul class="guru-timeline">
                <li><time>08:15 WIB</time><strong>Dispensasi</strong><p>Menyetujui dispensasi keterlambatan siswa Ahmad Fauzi.</p></li>
                <li><time>07:45 WIB</time><strong>Penyitaan</strong><p>Mengamankan 1 vape pod milik siswa kelas XI IPS 3.</p></li>
                <li><time>07:10 WIB</time><strong>Presensi Piket</strong><p>Membuka pos pengawasan gerbang utama bersama petugas.</p></li>
            </ul>
            <a class="guru-help-link" href="{{ route('guru.page', 'riwayat-pelanggaran') }}">ⓘ Butuh bantuan tata tertib? Hubungi Koordinator BK</a>
        </aside>
    </section>

    {{-- Formulir Operasional Database Backend --}}
    <section class="dashboard-grid operation-forms" style="margin-top: 24px; display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 16px;">
        <article class="guru-panel" id="form-laporan">
            <div class="guru-panel-heading"><div><h2>Catat Laporan Pelanggaran</h2><p>Formulir pencatatan pelanggaran langsung ke database.</p></div></div>
            <form method="POST" action="{{ route('reports.store') }}" class="guru-form" style="display: grid; gap: 10px;">
                @csrf
                <label for="report-student">Siswa</label>
                <select id="report-student" name="student_id" required style="padding: 8px; border-radius: 6px; border: 1px solid #cbd5e1;">
                    <option value="">Pilih siswa</option>
                    @foreach ($students ?? [] as $student)
                        <option value="{{ $student->id }}" @selected(old('student_id') == $student->id)>{{ $student->full_name }} ({{ $student->nis }})</option>
                    @endforeach
                </select>
                <label for="report-category">Kategori</label>
                <select id="report-category" name="category_id" required style="padding: 8px; border-radius: 6px; border: 1px solid #cbd5e1;">
                    <option value="">Pilih kategori</option>
                    @foreach ($categories ?? [] as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }} ({{ $category->points }} poin)</option>
                    @endforeach
                </select>
                <label for="report-occurred-at">Waktu kejadian</label>
                <input id="report-occurred-at" name="occurred_at" type="datetime-local" value="{{ old('occurred_at', now()->format('Y-m-d\TH:i')) }}" required style="padding: 8px; border-radius: 6px; border: 1px solid #cbd5e1;">
                <label for="report-description">Keterangan kejadian</label>
                <textarea id="report-description" name="description" rows="3" maxlength="5000" placeholder="Jelaskan kronologi kejadian..." style="padding: 8px; border-radius: 6px; border: 1px solid #cbd5e1;">{{ old('description') }}</textarea>
                <button class="guru-button guru-button-primary" type="submit">Simpan Laporan</button>
            </form>
        </article>

        <article class="guru-panel" id="form-sitaan">
            <div class="guru-panel-heading"><div><h2>Catat Barang Sitaan</h2><p>Catat barang yang disita saat pemeriksaan.</p></div></div>
            <form method="POST" action="{{ route('confiscated-items.store') }}" class="guru-form" style="display: grid; gap: 10px;">
                @csrf
                <label for="confiscate-student">Siswa pemilik barang</label>
                <select id="confiscate-student" name="student_id" required style="padding: 8px; border-radius: 6px; border: 1px solid #cbd5e1;">
                    <option value="">Pilih siswa</option>
                    @foreach ($students ?? [] as $student)
                        <option value="{{ $student->id }}">{{ $student->full_name }} ({{ $student->nis }})</option>
                    @endforeach
                </select>
                <label for="item-name">Nama barang</label>
                <input id="item-name" name="item_name" maxlength="255" placeholder="Contoh: Smartphone saat KBM" required style="padding: 8px; border-radius: 6px; border: 1px solid #cbd5e1;">
                <label for="item-occurred-at">Waktu penyitaan</label>
                <input id="item-occurred-at" name="confiscated_at" type="datetime-local" value="{{ old('confiscated_at', now()->format('Y-m-d\TH:i')) }}" required style="padding: 8px; border-radius: 6px; border: 1px solid #cbd5e1;">
                <label for="item-description">Keterangan / Lokasi penyimpanan</label>
                <textarea id="item-description" name="description" rows="2" maxlength="5000" placeholder="Contoh: Disimpan di lemari BK" style="padding: 8px; border-radius: 6px; border: 1px solid #cbd5e1;"></textarea>
                <button class="guru-button guru-button-primary" type="submit">Catat Barang Disita</button>
            </form>
        </article>
    </section>

    @if (!empty($heldItems) && $heldItems->isNotEmpty())
        <section class="guru-panel" style="margin-top: 24px;">
            <div class="guru-panel-heading"><div><h2>Barang Sitaan Aktif</h2><p>Daftar barang yang masih disimpan dan dapat dikembalikan.</p></div></div>
            <div class="guru-table-wrap">
                <table class="guru-table">
                    <thead><tr><th>Waktu</th><th>Nama Barang</th><th>Pemilik</th><th>Aksi Pengembalian</th></tr></thead>
                    <tbody>
                        @foreach ($heldItems as $item)
                            <tr>
                                <td>{{ \Illuminate\Support\Carbon::parse($item->confiscated_at)->format('d M Y H:i') }}</td>
                                <td><strong>{{ $item->item_name }}</strong></td>
                                <td>{{ $item->student_name }}</td>
                                <td>
                                    <form method="POST" action="{{ route('confiscated-items.return', $item->id) }}" style="display: flex; gap: 6px;">
                                        @csrf @method('PATCH')
                                        <input name="returned_to" placeholder="Nama penerima" required style="padding: 4px 8px; border-radius: 4px; border: 1px solid #cbd5e1; font-size: 0.72rem;">
                                        <button class="guru-button guru-button-light" type="submit" style="padding: 4px 8px; font-size: 0.72rem;">Kembalikan</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection

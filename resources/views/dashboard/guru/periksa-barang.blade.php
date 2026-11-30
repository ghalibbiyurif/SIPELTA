@extends('layouts.guru')

@section('title', 'SIPELTA | Periksa Barang Bawaan')

@section('content')
    <div class="guru-page-heading guru-heading-compact">
        <div><span class="guru-kicker">PIKET GERBANG BARAT · SHIFT PAGI</span><h1>Pemeriksaan Barang Bawaan Siswa</h1><p>Catat barang yang diamankan dan rekam pengembaliannya pada database.</p></div>
        <button class="guru-button guru-button-primary" type="button" data-scroll-to="seizure-form">＋ Catat Barang Sitaan</button>
    </div>
    @if (session('status'))<div class="notice success">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="notice error">{{ $errors->first() }}</div>@endif

    <section class="guru-stat-grid guru-stat-grid-three">
        <article class="guru-stat-card"><div class="guru-stat-title">Pemeriksaan Hari Ini</div><strong>{{ number_format($itemsToday) }} <small>Barang</small></strong><p>Tercatat di database</p></article>
        <article class="guru-stat-card guru-stat-warning"><div class="guru-stat-title">Barang Masih Disita</div><strong>{{ number_format($itemsHeld) }} <small>Barang</small></strong><p>Menunggu pengembalian</p></article>
        <article class="guru-stat-card guru-stat-blue"><div class="guru-stat-title">Laporan Menunggu</div><strong>{{ number_format($pendingReports) }} <small>Laporan</small></strong><p>Menunggu verifikasi Guru BK</p></article>
    </section>

    <div class="guru-record-layout guru-item-layout">
        <section class="guru-panel" id="seizure-form">
            <div class="guru-panel-heading"><div><h2>Formulir Pencatatan Barang Sitaan</h2><p>Lengkapi identitas siswa dan detail barang bawaan.</p></div></div>
            <form method="POST" action="{{ route('confiscated-items.store') }}" class="guru-form">
                @csrf
                <div class="guru-form-grid">
                    <div class="guru-form-full"><label for="item-student">Siswa</label><select id="item-student" name="student_id" required><option value="">Pilih siswa</option>@foreach ($students as $student)<option value="{{ $student->id }}" @selected(old('student_id') == $student->id)>{{ $student->full_name }} — {{ $student->nis }}</option>@endforeach</select></div>
                    <div class="guru-form-full"><label for="item-name">Nama barang sitaan</label><input id="item-name" name="item_name" value="{{ old('item_name') }}" maxlength="255" required></div>
                    <div><label for="item-time">Waktu penyitaan</label><input id="item-time" type="datetime-local" name="confiscated_at" value="{{ old('confiscated_at', now()->format('Y-m-d\TH:i')) }}" required></div>
                    <div class="guru-form-full"><label for="item-notes">Kategori dan catatan</label><textarea id="item-notes" name="description" rows="3" maxlength="5000" placeholder="Kategori, jumlah, lokasi penyimpanan, dan catatan petugas">{{ old('description') }}</textarea></div>
                </div>
                <div class="guru-info-callout">Barang yang disimpan akan berstatus “Disita”. Gunakan aksi pada riwayat untuk mencatat penyerahan kembali kepada orang tua/wali.</div>
                <div class="guru-form-actions"><button class="guru-button guru-button-light" type="reset">Reset</button><button class="guru-button guru-button-primary" type="submit">▣ Simpan &amp; Amankan Barang</button></div>
            </form>
        </section>
        <aside class="guru-panel">
            <div class="guru-panel-heading"><div><h2>Barang Sitaan Terbaru</h2><p>Data barang dari database</p></div><span class="guru-count-badge">{{ $confiscatedItems->count() }}</span></div>
            <div class="guru-seizure-list">
                @forelse ($confiscatedItems->take(5) as $item)
                    <article><div class="guru-seizure-icon">▣</div><div><strong>{{ $item->item_name }}</strong><small>{{ $item->student_name }} · {{ $item->class_name ?? '—' }}</small><span>{{ ucfirst($item->status) }} · {{ \Illuminate\Support\Carbon::parse($item->confiscated_at)->format('H:i') }}</span></div></article>
                @empty
                    <p>Belum ada barang sitaan tercatat.</p>
                @endforelse
            </div>
            <div class="guru-info-callout">ⓘ Catat identitas penerima saat barang diserahkan kembali.</div>
        </aside>
    </div>

    <section class="guru-panel guru-table-panel">
        <div class="guru-panel-heading"><div><h2>Riwayat Barang Sitaan</h2><p>Catatan barang bawaan siswa</p></div><label class="guru-inline-search">⌕ <input type="search" placeholder="Cari siswa atau barang..." data-table-search></label></div>
        <div class="guru-table-wrap"><table class="guru-table" data-filter-table>
            <thead><tr><th>Waktu</th><th>Siswa</th><th>Kelas</th><th>Barang &amp; Catatan</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($confiscatedItems as $item)
                    <tr>
                        <td>{{ \Illuminate\Support\Carbon::parse($item->confiscated_at)->format('d M Y H:i') }}</td>
                        <td><strong>{{ $item->student_name }}</strong><small>NIS: {{ $item->nis }}</small></td>
                        <td>{{ $item->class_name ?? '—' }}</td>
                        <td>{{ $item->item_name }}<small>{{ $item->description ?: '—' }}</small></td>
                        <td><span class="guru-status {{ $item->status === 'disita' ? 'guru-status-warn' : 'guru-status-success' }}">{{ ucfirst($item->status) }}</span>@if ($item->returned_to)<small>Diserahkan kepada {{ $item->returned_to }}</small>@endif</td>
                        <td>
                            @if ($item->status === 'disita')
                                <form method="POST" action="{{ route('confiscated-items.return', $item->id) }}" class="guru-inline-return-form">
                                    @csrf @method('PATCH')
                                    <label class="sr-only" for="returned-to-{{ $item->id }}">Nama penerima</label>
                                    <input id="returned-to-{{ $item->id }}" name="returned_to" maxlength="255" placeholder="Nama penerima" required>
                                    <button class="guru-text-button" type="submit">Catat kembali</button>
                                </form>
                            @else
                                <span>—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada barang sitaan tercatat.</td></tr>
                @endforelse
            </tbody>
        </table></div>
    </section>
@endsection

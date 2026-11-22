@extends('layouts.sipelta')

@section('title', 'SIPELTA | Dashboard Guru')

@section('content')
    <div class="page-topbar page-topbar-compact">
        <div class="page-meta">
            <span class="eyebrow">SIPELTA / Dashboard / {{ ucfirst($user['role'] ?? 'guru') }}</span>
            <h2>Selamat datang, {{ $user['full_name'] ?? 'Pengguna' }}</h2>
        </div>
        <div class="profile-mini">
            <span class="status-pill">Akun aktif</span>
            <div class="user-box">
                <div class="user-avatar small">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user['full_name'] ?? 'U', 0, 1)) }}</div>
                <div><strong>{{ $user['full_name'] ?? 'Pengguna' }}</strong><small>{{ strtoupper($user['role'] ?? 'guru') }}</small></div>
            </div>
        </div>
    </div>

    @if (session('status'))
        <div class="notice success">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="notice error">{{ $errors->first() }}</div>
    @endif

    <section class="summary-cards guru-summary">
        <div class="summary-item"><div class="summary-label">Keterlambatan Hari Ini</div><div class="summary-value">{{ number_format($lateToday) }}</div><small>Dari laporan dan kategori aktif</small></div>
        <div class="summary-item"><div class="summary-label">Pemeriksaan Barang Hari Ini</div><div class="summary-value">{{ number_format($itemsToday) }}</div><small>Barang yang dicatat hari ini</small></div>
        <div class="summary-item highlight-item"><div class="summary-label">Menunggu Verifikasi</div><div class="summary-value">{{ number_format($pendingReports) }}</div><small>Laporan belum diproses</small></div>
        <div class="summary-item"><div class="summary-label">Barang Masih Disita</div><div class="summary-value">{{ number_format($itemsHeld) }}</div><small>Belum dikembalikan atau dimusnahkan</small></div>
    </section>

    <section class="action-grid">
        <div class="action-card"><div class="action-icon">◔</div><div><h4>Catat Pelanggaran</h4><p>Catat laporan baru untuk siswa aktif.</p></div><a class="action-btn" href="#form-laporan">Buka Formulir</a></div>
        <div class="action-card"><div class="action-icon">◌</div><div><h4>Periksa Barang Bawaan</h4><p>Catat barang sitaan dan siswa pemiliknya.</p></div><a class="action-btn" href="#form-sitaan">Mulai Pemeriksaan</a></div>
        <div class="action-card"><div class="action-icon">◍</div><div><h4>Verifikasi Laporan</h4><p>Tinjau dan tentukan status laporan.</p></div><a class="action-btn" href="#verifikasi">Tinjau Laporan</a></div>
    </section>

    <section class="split-layout">
        <div class="panel-box panel-large" id="verifikasi">
            <div class="panel-header compact-header"><h3>Laporan Menunggu Verifikasi</h3></div>
            <div class="table-scroll">
                <table class="teacher-table">
                    <thead><tr><th>Waktu</th><th>Pelapor</th><th>Nama Siswa</th><th>Kelas</th><th>Jenis</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @forelse ($reports as $report)
                            <tr>
                                <td>{{ \Illuminate\Support\Carbon::parse($report->occurred_at)->format('d M H:i') }}</td>
                                <td>{{ $report->reporter_name ?? '—' }}</td>
                                <td>{{ $report->student_name }}</td>
                                <td>{{ $report->class_name ?? '—' }}</td>
                                <td>
                                    {{ $report->category_name }}
                                    @if ($report->inspection_id)
                                        <ul class="finding-list">
                                            @foreach ($inspectionFindings->get($report->inspection_id, collect())->where('is_compliant', false) as $finding)
                                                <li>{{ $finding->criterion_label }}@if ($finding->details): {{ $finding->details }}@endif</li>
                                            @endforeach
                                        </ul>
                                        @foreach ($inspectionEvidence->get($report->inspection_id, collect()) as $photo)
                                            <a class="evidence-link" href="{{ route('inspection-evidence.show', $photo->id) }}" target="_blank" rel="noopener">{{ $photo->original_name }}</a>
                                        @endforeach
                                    @endif
                                </td>
                                <td class="action-cell">
                                    <form method="POST" action="{{ route('reports.verify', $report->id) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="terverifikasi">
                                        <input type="text" name="notes" maxlength="5000" placeholder="Catatan (opsional)">
                                        <button class="primary-btn small" type="submit">Setujui</button>
                                    </form>
                                    <form method="POST" action="{{ route('reports.verify', $report->id) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="ditolak">
                                        <input type="text" name="notes" maxlength="5000" placeholder="Alasan (opsional)">
                                        <button class="secondary-btn" type="submit">Tolak</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6">Tidak ada laporan yang menunggu verifikasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="panel-box right-panel" id="barang-sitaan">
            <div class="panel-header compact-header"><h3>Barang Masih Disita</h3></div>
            <ul class="timeline-list">
                @forelse ($items as $item)
                    <li>
                        <span class="time">{{ \Illuminate\Support\Carbon::parse($item->confiscated_at)->format('d/m H:i') }}</span>
                        <div>
                            <strong>{{ $item->item_name }} · {{ $item->student_name }}</strong>
                            <form method="POST" action="{{ route('confiscated-items.return', $item->id) }}" class="inline-form">
                                @csrf @method('PATCH')
                                <input name="returned_to" placeholder="Nama penerima" required>
                                <button class="secondary-btn" type="submit">Kembalikan</button>
                            </form>
                        </div>
                    </li>
                @empty
                    <li>Tidak ada barang yang masih disita.</li>
                @endforelse
            </ul>
        </div>
    </section>

    <section class="dashboard-grid operation-forms">
        <article class="panel-box" id="form-laporan">
            <h3>Catat Laporan Pelanggaran</h3>
            <form method="POST" action="{{ route('reports.store') }}" class="data-form">
                @csrf
                <label for="report-student">Siswa</label>
                <select id="report-student" name="student_id" required>
                    <option value="">Pilih siswa</option>
                    @foreach ($students as $student)
                        <option value="{{ $student->id }}" @selected(old('student_id') == $student->id)>{{ $student->full_name }} ({{ $student->nis }})</option>
                    @endforeach
                </select>
                <label for="report-category">Kategori</label>
                <select id="report-category" name="category_id" required>
                    <option value="">Pilih kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }} ({{ $category->points }} poin)</option>
                    @endforeach
                </select>
                <label for="report-occurred-at">Waktu kejadian</label>
                <input id="report-occurred-at" name="occurred_at" type="datetime-local" value="{{ old('occurred_at') }}">
                <label for="report-description">Keterangan</label>
                <textarea id="report-description" name="description" rows="3">{{ old('description') }}</textarea>
                <button class="primary-btn small" type="submit">Simpan Laporan</button>
            </form>
        </article>
        <article class="panel-box" id="form-sitaan">
            <h3>Catat Barang Sitaan</h3>
            <form method="POST" action="{{ route('confiscated-items.store') }}" class="data-form">
                @csrf
                <label for="item-student">Siswa</label>
                <select id="item-student" name="student_id" required>
                    <option value="">Pilih siswa</option>
                    @foreach ($students as $student)
                        <option value="{{ $student->id }}" @selected(old('student_id') == $student->id)>{{ $student->full_name }} ({{ $student->nis }})</option>
                    @endforeach
                </select>
                <label for="item-report">Laporan terkait (opsional)</label>
                <select id="item-report" name="report_id">
                    <option value="">Tidak terkait laporan</option>
                    @foreach ($recentReports as $report)
                        <option value="{{ $report->id }}" @selected(old('report_id') == $report->id)>{{ $report->student_name }} — {{ $report->category_name }}</option>
                    @endforeach
                </select>
                <label for="item-name">Nama barang</label>
                <input id="item-name" name="item_name" value="{{ old('item_name') }}" required maxlength="255">
                <label for="item-description">Keterangan</label>
                <textarea id="item-description" name="description" rows="3">{{ old('description') }}</textarea>
                <button class="primary-btn small" type="submit">Simpan Barang Sitaan</button>
            </form>
        </article>
    </section>

    <section class="activity-panel">
        <h3>Aktivitas Verifikasi Terakhir</h3>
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

    <section class="table-panel" id="riwayat">
        <div class="table-header"><h3>Riwayat Laporan Terbaru</h3></div>
        <div class="table-scroll">
            <table>
                <thead><tr><th>Waktu</th><th>Nama Siswa</th><th>Kelas</th><th>Kategori</th><th>Poin</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($recentReports as $report)
                        <tr>
                            <td>{{ \Illuminate\Support\Carbon::parse($report->occurred_at)->format('d M Y H:i') }}</td>
                            <td>{{ $report->student_name }}</td><td>{{ $report->class_name ?? '—' }}</td>
                            <td>{{ $report->category_name }}</td><td>{{ number_format($report->points) }}</td>
                            <td><span class="status {{ $report->status === 'terverifikasi' ? 'verified' : ($report->status === 'menunggu' ? 'pending' : 'rejected') }}">{{ ucfirst($report->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6">Belum ada laporan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

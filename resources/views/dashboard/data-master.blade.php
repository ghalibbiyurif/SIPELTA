@extends('layouts.sipelta')

@section('title', 'SIPELTA | Data Master')

@section('content')
    @php
        $tabLabels = [
            'users' => ['Pengguna', $totalUsers],
            'students' => ['Siswa', $studentCount],
            'classes' => ['Kelas & Rombel', $classCount],
            'categories' => ['Kategori Pelanggaran', $categoryCount],
        ];
    @endphp

    <div class="page-topbar page-topbar-spread">
        <div class="page-meta">
            <span class="eyebrow">SIPELTA / Administrasi / Kelola Data Master</span>
            <h2>Kelola Data Master &amp; Konfigurasi Sistem</h2>
        </div>
        <div class="top-actions top-actions-right">
            @if ($tab === 'students')
                <a class="soft-btn" href="{{ route('students.create') }}">+ Tambah Siswa</a>
            @else
                <a class="soft-btn" href="{{ route('master-data.create', $tab) }}">+ Tambah {{ $tabLabels[$tab][0] }}</a>
            @endif
        </div>
    </div>

    @if (session('status'))
        <div class="notice success">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="notice error">{{ $errors->first() }}</div>
    @endif

    <section class="overview-row">
        @foreach ($tabLabels as $key => [$label, $count])
            <a class="mini-summary data-tab {{ $tab === $key ? 'selected' : '' }}" href="{{ route('data-master', ['tab' => $key]) }}">
                <span>{{ $label }}</span><strong>{{ number_format($count) }} {{ $key === 'users' ? 'Akun' : ($key === 'students' ? 'Siswa' : ($key === 'classes' ? 'Kelas' : 'Aturan')) }}</strong>
            </a>
        @endforeach
    </section>

    @if ($tab === 'students')
        <section class="filters-panel">
            <form class="filter-group" method="GET" action="{{ route('data-master') }}">
                <input type="hidden" name="tab" value="students">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama, NIS, NISN, atau kelas..." aria-label="Cari siswa">
                <select name="class_id" aria-label="Filter kelas">
                    <option value="">Semua kelas</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}" @selected(request('class_id') == $class->id)>{{ $class->name }}</option>
                    @endforeach
                </select>
                <select name="status" aria-label="Filter status">
                    <option value="">Semua status</option>
                    @foreach (['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif', 'lulus' => 'Lulus'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="primary-btn small" type="submit">Cari</button>
                <a class="ghost-btn" href="{{ route('students.template') }}">Unduh Template CSV</a>
            </form>
            <form class="import-form" method="POST" action="{{ route('students.import') }}" enctype="multipart/form-data">
                @csrf
                <label for="student-csv">Impor siswa (CSV, gunakan template di atas)</label>
                <input id="student-csv" type="file" name="file" accept=".csv,text/csv" required>
                <button class="primary-btn small" type="submit">Impor CSV</button>
            </form>
        </section>

        <section class="stats-bars">
            <div class="mini-stat"><span>Siswa Aktif</span><strong>{{ number_format($activeStudentCount) }}</strong><small>Status aktif pada data siswa</small></div>
            <div class="mini-stat"><span>Siswa Nonaktif / Lulus</span><strong>{{ number_format($inactiveStudentCount) }}</strong><small>Data tetap disimpan untuk riwayat</small></div>
            <div class="mini-stat warn"><span>Total Laporan</span><strong>{{ number_format($totalReports) }}</strong><small>Semua status laporan</small></div>
            <div class="mini-stat danger"><span>Laporan Menunggu</span><strong>{{ number_format($pendingReports) }}</strong><small>{{ number_format($studentsWithReports) }} siswa memiliki laporan</small></div>
        </section>

        <section class="table-panel data-table-panel">
            <div class="table-scroll">
                <table>
                    <thead><tr><th>Profil Siswa</th><th>NIS / NISN</th><th>Rombel</th><th>Gender</th><th>Poin Terverifikasi</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @forelse ($students as $student)
                            <tr>
                                <td class="profile-cell">{{ $student->full_name }}</td>
                                <td>{{ $student->nis }}<br><small>{{ $student->nisn ?? 'NISN belum diisi' }}</small></td>
                                <td>{{ $student->class_name ?? 'Belum ditentukan' }}</td>
                                <td>{{ $student->gender ?? '—' }}</td>
                                <td><span class="point-badge point-blue">{{ number_format($student->total_points ?? 0) }}</span></td>
                                <td><span class="status {{ $student->status === 'aktif' ? 'active' : 'warning' }}">{{ ucfirst($student->status) }}</span></td>
                                <td class="action-cell">
                                    <a class="secondary-btn" href="{{ route('students.edit', $student->id) }}">Ubah</a>
                                    <form method="POST" action="{{ route('students.destroy', $student->id) }}" onsubmit="return confirm('Hapus data siswa ini?')">
                                        @csrf @method('DELETE')
                                        <button class="secondary-btn" type="submit">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7">Tidak ada data siswa yang cocok dengan filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrap">{{ $students->links() }}</div>
        </section>
    @elseif ($tab === 'users')
        <section class="table-panel data-table-panel">
            <div class="table-scroll">
                <table>
                    <thead><tr><th>Nama Pengguna</th><th>Email</th><th>Peran</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @forelse ($users as $account)
                            <tr>
                                <td>{{ $account->full_name }}</td>
                                <td>{{ $account->email ?? 'Email belum tersinkron' }}</td>
                                <td>{{ strtoupper($account->role) }}</td>
                                <td><span class="status {{ $account->is_active ? 'active' : 'warning' }}">{{ $account->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                <td class="action-cell">
                                    <a class="secondary-btn" href="{{ route('master-data.edit', ['entity' => 'users', 'id' => $account->id]) }}">Ubah</a>
                                    @if ($account->is_active)
                                        <form method="POST" action="{{ route('master-data.destroy', ['entity' => 'users', 'id' => $account->id]) }}" onsubmit="return confirm('Nonaktifkan akun ini?')">
                                            @csrf @method('DELETE')
                                            <button class="secondary-btn" type="submit">Nonaktifkan</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5">Belum ada akun.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        <div class="notice">Pembuatan akun login dan perubahan kredensial memerlukan SUPABASE_SERVICE_ROLE_KEY pada konfigurasi server.</div>
    @elseif ($tab === 'classes')
        <section class="table-panel data-table-panel">
            <div class="table-scroll">
                <table>
                    <thead><tr><th>Nama Kelas</th><th>Tingkat</th><th>Tahun Ajaran</th><th>Wali Kelas</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @forelse ($classRecords as $class)
                            <tr>
                                <td>{{ $class->name }}</td><td>{{ $class->grade ?? '—' }}</td><td>{{ $class->academic_year }}</td>
                                <td>{{ $class->teacher_name ?? 'Belum ditentukan' }}</td>
                                <td><span class="status {{ $class->is_active ? 'active' : 'warning' }}">{{ $class->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                <td class="action-cell">
                                    <a class="secondary-btn" href="{{ route('master-data.edit', ['entity' => 'classes', 'id' => $class->id]) }}">Ubah</a>
                                    @if ($class->is_active)
                                        <form method="POST" action="{{ route('master-data.destroy', ['entity' => 'classes', 'id' => $class->id]) }}" onsubmit="return confirm('Nonaktifkan kelas ini?')">
                                            @csrf @method('DELETE')
                                            <button class="secondary-btn" type="submit">Nonaktifkan</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6">Belum ada kelas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @else
        <section class="table-panel data-table-panel">
            <div class="table-scroll">
                <table>
                    <thead><tr><th>Kategori</th><th>Deskripsi</th><th>Poin</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @forelse ($categories as $category)
                            <tr>
                                <td>{{ $category->name }}</td><td>{{ $category->description ?? '—' }}</td><td>{{ number_format($category->points) }}</td>
                                <td><span class="status {{ $category->is_active ? 'active' : 'warning' }}">{{ $category->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                <td class="action-cell">
                                    <a class="secondary-btn" href="{{ route('master-data.edit', ['entity' => 'categories', 'id' => $category->id]) }}">Ubah</a>
                                    @if ($category->is_active)
                                        <form method="POST" action="{{ route('master-data.destroy', ['entity' => 'categories', 'id' => $category->id]) }}" onsubmit="return confirm('Nonaktifkan kategori ini?')">
                                            @csrf @method('DELETE')
                                            <button class="secondary-btn" type="submit">Nonaktifkan</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5">Belum ada kategori.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection

@extends('layouts.sipelta')

@section('title', 'SIPELTA | ' . ($student ? 'Ubah Siswa' : 'Tambah Siswa'))

@section('content')
    <div class="page-topbar">
        <div class="page-meta">
            <span class="eyebrow">SIPELTA / Administrasi / Data Siswa</span>
            <h2>{{ $student ? 'Ubah Data Siswa' : 'Tambah Siswa' }}</h2>
        </div>
        <a class="ghost-btn" href="{{ route('data-master') }}">Kembali</a>
    </div>

    @if ($errors->any())
        <div class="notice error">{{ $errors->first() }}</div>
    @endif

    <section class="panel-box form-panel">
        <form method="POST" action="{{ $student ? route('students.update', $student->id) : route('students.store') }}" class="data-form">
            @csrf
            @if ($student) @method('PUT') @endif

            <label for="nis">NIS</label>
            <input id="nis" name="nis" value="{{ old('nis', $student->nis ?? '') }}" maxlength="255" required>

            <label for="nisn">NISN</label>
            <input id="nisn" name="nisn" value="{{ old('nisn', $student->nisn ?? '') }}" maxlength="255">

            <label for="full-name">Nama lengkap</label>
            <input id="full-name" name="full_name" value="{{ old('full_name', $student->full_name ?? '') }}" maxlength="255" required>

            <label for="gender">Gender</label>
            <select id="gender" name="gender">
                <option value="">Belum diisi</option>
                <option value="L" @selected(old('gender', $student->gender ?? '') === 'L')>Laki-laki</option>
                <option value="P" @selected(old('gender', $student->gender ?? '') === 'P')>Perempuan</option>
            </select>

            <label for="class-id">Rombel</label>
            <select id="class-id" name="class_id">
                <option value="">Belum ditentukan</option>
                @foreach ($classes as $class)
                    <option value="{{ $class->id }}" @selected(old('class_id', $student->class_id ?? '') == $class->id)>{{ $class->name }} — {{ $class->academic_year }}</option>
                @endforeach
            </select>

            <label for="status">Status</label>
            <select id="status" name="status" required>
                @foreach (['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif', 'lulus' => 'Lulus'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('status', $student->status ?? 'aktif') === $value)>{{ $label }}</option>
                @endforeach
            </select>

            <button class="primary-btn small" type="submit">{{ $student ? 'Simpan Perubahan' : 'Simpan Siswa' }}</button>
        </form>
    </section>
@endsection

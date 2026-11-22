@extends('layouts.sipelta')

@php
    $labels = ['users' => 'Pengguna', 'classes' => 'Kelas & Rombel', 'categories' => 'Kategori Pelanggaran'];
    $isEditing = $record !== null;
@endphp

@section('title', 'SIPELTA | ' . ($isEditing ? 'Ubah ' : 'Tambah ') . $labels[$entity])

@section('content')
    <div class="page-topbar">
        <div class="page-meta">
            <span class="eyebrow">SIPELTA / Administrasi / Data Master</span>
            <h2>{{ $isEditing ? 'Ubah' : 'Tambah' }} {{ $labels[$entity] }}</h2>
        </div>
        <a class="ghost-btn" href="{{ route('data-master', ['tab' => $entity]) }}">Kembali</a>
    </div>

    @if ($errors->any())
        <div class="notice error">{{ $errors->first() }}</div>
    @endif

    <section class="panel-box form-panel">
        <form class="data-form" method="POST" action="{{ $isEditing ? route('master-data.update', ['entity' => $entity, 'id' => $record->id]) : route('master-data.store', $entity) }}">
            @csrf
            @if ($isEditing) @method('PUT') @endif

            @if ($entity === 'users')
                <label for="full-name">Nama lengkap</label>
                <input id="full-name" name="full_name" value="{{ old('full_name', $record->full_name ?? '') }}" maxlength="255" required>
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $record->email ?? '') }}" maxlength="255" required>
                <label for="role">Peran</label>
                <select id="role" name="role" required>
                    @foreach (['admin' => 'Admin', 'guru' => 'Guru', 'osis' => 'OSIS'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('role', $record->role ?? 'guru') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @if ($isEditing)
                    <label for="is-active">Status akun</label>
                    <select id="is-active" name="is_active" required>
                        <option value="1" @selected((string) old('is_active', (int) $record->is_active) === '1')>Aktif</option>
                        <option value="0" @selected((string) old('is_active', (int) $record->is_active) === '0')>Nonaktif</option>
                    </select>
                    <label for="password">Kata sandi baru (opsional)</label>
                @else
                    <label for="password">Kata sandi awal</label>
                @endif
                <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" {{ $isEditing ? '' : 'required' }}>
                @if ($isEditing)
                    <small>Kosongkan jika email dan kata sandi tidak diubah. Perubahan kredensial memerlukan service-role key server.</small>
                @endif
            @elseif ($entity === 'classes')
                <label for="name">Nama kelas</label>
                <input id="name" name="name" value="{{ old('name', $record->name ?? '') }}" maxlength="255" required>
                <label for="grade">Tingkat</label>
                <select id="grade" name="grade">
                    <option value="">Tidak ditentukan</option>
                    @foreach ([10, 11, 12] as $grade)
                        <option value="{{ $grade }}" @selected((string) old('grade', $record->grade ?? '') === (string) $grade)>Kelas {{ $grade }}</option>
                    @endforeach
                </select>
                <label for="academic-year">Tahun ajaran</label>
                <input id="academic-year" name="academic_year" value="{{ old('academic_year', $record->academic_year ?? '') }}" maxlength="20" placeholder="2025/2026" required>
                <label for="teacher">Wali kelas</label>
                <select id="teacher" name="homeroom_teacher_id">
                    <option value="">Belum ditentukan</option>
                    @foreach ($teachers as $teacher)
                        <option value="{{ $teacher->id }}" @selected(old('homeroom_teacher_id', $record->homeroom_teacher_id ?? '') === $teacher->id)>{{ $teacher->full_name }}{{ $teacher->is_active ? '' : ' (nonaktif)' }}</option>
                    @endforeach
                </select>
                <label for="is-active">Status kelas</label>
                <select id="is-active" name="is_active" required>
                    <option value="1" @selected((string) old('is_active', (int) ($record->is_active ?? true)) === '1')>Aktif</option>
                    <option value="0" @selected((string) old('is_active', (int) ($record->is_active ?? true)) === '0')>Nonaktif</option>
                </select>
            @else
                <label for="name">Nama kategori</label>
                <input id="name" name="name" value="{{ old('name', $record->name ?? '') }}" maxlength="255" required>
                <label for="description">Deskripsi</label>
                <textarea id="description" name="description" rows="4" maxlength="5000">{{ old('description', $record->description ?? '') }}</textarea>
                <label for="points">Poin</label>
                <input id="points" name="points" type="number" min="0" step="1" value="{{ old('points', $record->points ?? 0) }}" required>
                <label for="is-active">Status kategori</label>
                <select id="is-active" name="is_active" required>
                    <option value="1" @selected((string) old('is_active', (int) ($record->is_active ?? true)) === '1')>Aktif</option>
                    <option value="0" @selected((string) old('is_active', (int) ($record->is_active ?? true)) === '0')>Nonaktif</option>
                </select>
            @endif

            <button class="primary-btn small" type="submit">{{ $isEditing ? 'Simpan Perubahan' : 'Tambah' }}</button>
        </form>
    </section>
@endsection

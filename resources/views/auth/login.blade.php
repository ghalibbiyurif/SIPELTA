<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIPELTA | Login</title>
    <meta name="supabase-url" content="{{ config('services.supabase.url') }}">
    <meta name="supabase-anon-key" content="{{ config('services.supabase.anon_key') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-body">
    <div class="login-container">
        <div class="brand-panel">
            <div class="brand-header">
                <span class="brand-badge">SIPELTA</span>
                <span class="brand-inst">SMAN 1 CILEUNYI</span>
            </div>
            <div class="brand-content">
                <span class="brand-kicker">APLIKASI MANAJEMEN TATA TERTIB TERPADU</span>
                <h1>SIPELTA</h1>
                <p>Sistem Pencatatan Pelanggaran Tata Tertib Siswa SMAN 1 Cileunyi.</p>
                <div class="feature-list">
                    <div class="feature-item">
                        <span>Pencatatan Lebih Terstruktur</span>
                        <small>Input digital pelanggaran, keterlambatan, dan penyitaan barang secara real-time.</small>
                    </div>
                    <div class="feature-item">
                        <span>Verifikasi Laporan Berjenjang</span>
                        <small>Alur validasi laporan dari petugas OSIS, Guru Piket atau BK, hingga Admin Sekolah.</small>
                    </div>
                    <div class="feature-item">
                        <span>Analisis Tren Pelanggaran</span>
                        <small>Ringkasan data untuk mendukung pembinaan siswa yang lebih terarah.</small>
                    </div>
                </div>
            </div>
            <div class="brand-footer">
                <div class="brand-stat">
                    <span>PORTAL SEKOLAH</span>
                    <strong>SMAN 1 Cileunyi</strong>
                </div>
                <div class="brand-stat">
                    <span>TAHUN AJARAN</span>
                    <strong>2025/2026</strong>
                </div>
            </div>
        </div>

        <div class="form-panel">
            <div class="form-content">
                <h2>Masuk ke Akun Anda</h2>
                <p>Silakan masukkan kredensial terdaftar untuk mengakses sistem SIPELTA.</p>

                <form class="login-form" id="supabase-login-form" data-role-login>
                    @csrf
                    <div class="login-field">
                        <label for="email">Email terdaftar</label>
                        <div class="field">
                            <span class="field-icon" aria-hidden="true">@</span>
                            <input id="email" name="email" type="email" autocomplete="username" placeholder="nama@sekolah.sch.id" required aria-label="Email terdaftar">
                        </div>
                    </div>

                    <div class="login-field">
                        <label for="password">Kata sandi</label>
                        <div class="field">
                            <span class="field-icon" aria-hidden="true">●</span>
                            <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi" required aria-label="Kata sandi">
                        </div>
                    </div>

                    <p id="login-error" class="login-error" role="alert" @if ($errors->has('login')) @else hidden @endif>{{ $errors->first('login') }}</p>

                    <button type="submit" class="primary-btn" id="login-submit">Masuk <span>→</span></button>
                </form>

                <div class="role-availability">
                    <span>Peran yang tersedia</span>
                    <div><strong>Admin</strong><strong>Guru</strong><strong>OSIS</strong></div>
                </div>

                <div class="info-box">
                    <span class="info-icon">i</span>
                    <p>Halaman tujuan ditentukan otomatis dari peran akun Anda. Gunakan email yang terdaftar di Supabase Auth.</p>
                </div>

                <div class="contact-row">
                    <span>Kendala akses akun?</span>
                    <a href="mailto:admin.sipelta@sman1cileunyi.sch.id">Hubungi Admin Sistem ↗</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

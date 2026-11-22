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
                <span class="brand-kicker">SISTEM KEDISIPLINAN SISWA</span>
                <h1>Mewujudkan Lingkungan Sekolah yang Tertib, Aman, dan Berintegritas.</h1>
                <p>Platform pencatatan, pemantauan, dan pembinaan kedisiplinan siswa SMAN 1 Cileunyi berbasis data terpadu dan transparan.</p>
                <div class="feature-list">
                    <div class="feature-item">
                        <span>Pencatatan Presisi</span>
                        <small>Rekap pelanggaran, keterlambatan, dan barang sitaan secara real-time.</small>
                    </div>
                    <div class="feature-item">
                        <span>Verifikasi Terpadu</span>
                        <small>Validasi laporan oleh Guru BK dan staf tata tertib dengan alur berjenjang.</small>
                    </div>
                    <div class="feature-item">
                        <span>Kolaborasi OSIS</span>
                        <small>Pemeriksaan rutin seragam dan atribut oleh petugas OSIS terdaftar.</small>
                    </div>
                </div>
            </div>
            <div class="brand-footer">
                <div class="brand-stat">
                    <span>STATUS SISTEM</span>
                    <strong>Sistem Normal</strong>
                </div>
                <div class="brand-stat">
                    <span>VERSI</span>
                    <strong>v2.4.0 (2026)</strong>
                </div>
            </div>
        </div>

        <div class="form-panel">
            <div class="form-content">
                <div class="login-tag">PORTAL MASUK</div>
                <h2>Masuk ke Akun Anda</h2>
                <p>Silakan masukkan kredensial terdaftar untuk mengakses sistem SIPELTA.</p>

                <form class="login-form" id="supabase-login-form" data-role-login>
                    @csrf
                    <label for="email">Email / Username</label>
                    <div class="field">
                        <span class="field-icon">◌</span>
                        <input id="email" name="email" type="text" autocomplete="username" value="guru.piket@sman1cileunyi.sch.id" required aria-label="Email atau username">
                    </div>

                    <label for="password">Kata Sandi</label>
                    <div class="field password-field">
                        <span class="field-icon">◍</span>
                        <input id="password" name="password" type="password" autocomplete="current-password" value="********" required aria-label="Kata sandi">
                        <span class="eye">◉</span>
                    </div>

                    <div class="form-row">
                        <label class="checkbox-row"><input type="checkbox" checked> <span>Ingat saya</span></label>
                        <a href="#">Lupa kata sandi?</a>
                    </div>

                    <fieldset class="role-switcher">
                        <legend>Login sebagai</legend>
                        <div class="pill-group" role="radiogroup" aria-label="Pilih peran akun">
                            <label class="role-option">
                                <input type="radio" name="role" value="admin" checked required>
                                <span>Admin</span>
                            </label>
                            <label class="role-option">
                                <input type="radio" name="role" value="guru" required>
                                <span>Guru</span>
                            </label>
                            <label class="role-option">
                                <input type="radio" name="role" value="osis" required>
                                <span>OSIS</span>
                            </label>
                        </div>
                    </fieldset>

                    <p id="login-error" class="login-error" role="alert" @if ($errors->has('login')) @else hidden @endif>{{ $errors->first('login') }}</p>

                    <button type="submit" class="primary-btn" id="login-submit">Masuk <span>→</span></button>
                </form>

                <div class="info-box">
                    <span class="info-icon">i</span>
                    <p>Akses sesuai peran: Admin, Guru, dan OSIS. Pilihan peran harus sesuai dengan peran akun yang diberikan administrator. Hubungi admin sekolah jika belum memiliki akun atau mengalami kendala login.</p>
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

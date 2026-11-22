# SIPELTA

SIPELTA adalah aplikasi Laravel untuk pencatatan data siswa, laporan pelanggaran, verifikasi, dan barang sitaan. Autentikasi menggunakan Supabase Auth; data aplikasi dibaca dan ditulis oleh backend Laravel melalui koneksi PostgreSQL.

## Persiapan

1. Salin `.env.example` menjadi `.env`, lalu isi `APP_KEY`, `APP_URL`, koneksi PostgreSQL Supabase (`DB_*`), `SUPABASE_URL`, dan `SUPABASE_ANON_KEY`. Jangan masukkan kredensial database atau service-role key ke variabel `VITE_*`.
2. Jalankan `database/supabase_schema.sql` di Supabase SQL Editor. Skrip ini idempoten, memperbarui profil, dan menambahkan tabel inspeksi OSIS/evidence.
3. Isi `SUPABASE_SERVICE_ROLE_KEY` hanya di `.env` server agar admin dapat membuat akun Auth. Jangan bagikan key ini ke browser atau repository.
4. Instal dependensi dan jalankan aplikasi:

   ```sh
   composer install
   npm install
   php artisan key:generate
   npm run build
   php artisan serve
   ```

5. Untuk menambahkan data uji yang aman dijalankan berulang, jalankan `php artisan db:seed --class=DemoDataSeeder`. Seeder hanya menambah baris contoh berlabel `DEMO`, tidak menimpa atau menghapus data yang ada, dan tidak membuat akun Auth. Satu inspeksi OSIS ikut dibuat jika ada profil OSIS aktif.

Untuk pengembangan frontend, jalankan `npm run dev`. Tes menggunakan SQLite terisolasi dan tidak memerlukan koneksi Supabase.

## Fitur terhubung

- Login Supabase dan sesi Laravel berbasis peran.
- Data master siswa: pencarian, filter, tambah, ubah, hapus aman untuk data yang belum memiliki riwayat, dan impor CSV.
- Admin: kelola akun/peran, kelas, rombel, kategori, dan data siswa.
- Laporan pelanggaran: pencatatan, verifikasi/penolakan, riwayat, dan ekspor CSV.
- OSIS: inspeksi kerapihan ber-checklist, lampiran bukti privat, dan riwayat laporan milik sendiri.
- Barang sitaan: pencatatan dan pencatatan pengembalian.
- Dashboard admin dan guru menggunakan agregasi dari tabel database.

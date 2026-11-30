<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureSupabaseRole;
use App\Http\Middleware\EnsureSupabaseSession;
use Tests\TestCase;

class RoleDashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            EnsureSupabaseSession::class,
            EnsureSupabaseRole::class,
        ]);
    }

    public function test_login_page_uses_email_and_does_not_preselect_account_credentials(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('type="email"', false)
            ->assertSee('name="email"', false)
            ->assertDontSee('name="role"', false)
            ->assertDontSee('value="********"', false);
    }

    public function test_teacher_dashboard_is_rendered_as_an_interactive_page(): void
    {
        $this->get('/guru')
            ->assertOk()
            ->assertSeeText('Selamat datang, Bu Rina Marlina, S.Pd.')
            ->assertSee('data-filter-table', false)
            ->assertDontSee('<img', false)
            ->assertSee('guru/catat-keterlambatan')
            ->assertSee('guru/periksa-barang')
            ->assertSee('guru/verifikasi-laporan')
            ->assertSee('guru/riwayat-pelanggaran');
    }

    public function test_teacher_navigation_opens_the_corresponding_pages(): void
    {
        $pages = [
            '/guru/catat-keterlambatan' => 'Catat Keterlambatan Siswa',
            '/guru/periksa-barang' => 'Pemeriksaan Barang Bawaan Siswa',
            '/guru/verifikasi-laporan' => 'Verifikasi Laporan Kerapihan',
            '/guru/riwayat-pelanggaran' => 'Riwayat Pelanggaran Siswa',
        ];

        foreach ($pages as $url => $heading) {
            $this->get($url)
                ->assertOk()
                ->assertSeeText($heading)
                ->assertSeeText('Menu utama')
                ->assertDontSee('<img', false);
        }
    }

    public function test_admin_navigation_opens_the_violation_trends_page(): void
    {
        $this->get('/admin')
            ->assertOk()
            ->assertSeeText('Selamat datang, Admin')
            ->assertSee('href="'.route('admin.trends').'"', false)
            ->assertSee('href="'.route('login').'"', false)
            ->assertSeeText('Kembali ke Login')
            ->assertSeeText('Pilih peran: Admin')
            ->assertSeeText('Tren Pelanggaran')
            ->assertDontSeeText('Catat Keterlambatan')
            ->assertDontSeeText('Periksa Barang Bawaan')
            ->assertDontSeeText('Verifikasi Laporan');

        $this->get('/admin/tren-pelanggaran')
            ->assertOk()
            ->assertSeeText('Tren & Statistik Pelanggaran Siswa')
            ->assertSeeText('Matriks Rekapitulasi Pelanggaran Bulanan')
            ->assertSeeText('Proporsi Kategori')
            ->assertSee('class="nav-item active"', false)
            ->assertDontSee('<img', false);
    }

    public function test_osis_dashboard_is_available(): void
    {
        $this->get('/osis')
            ->assertOk()
            ->assertSeeText('Dashboard OSIS');
    }
}

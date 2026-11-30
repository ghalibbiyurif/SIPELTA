<?php

namespace Tests\Feature;

use Database\Seeders\DemoDataSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseIntegrationTest extends TestCase
{
    private const ADMIN_ID = '00000000-0000-4000-8000-000000000001';

    private const TEACHER_ID = '00000000-0000-4000-8000-000000000002';

    private const OSIS_ID = '00000000-0000-4000-8000-000000000003';

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('profiles', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('email')->nullable();
            $table->string('full_name');
            $table->string('role');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('disciplinary_actions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('report_id');
            $table->string('action_type');
            $table->text('notes')->nullable();
            $table->uuid('action_by')->nullable();
            $table->timestampTz('action_at');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('classes', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->smallInteger('grade')->nullable();
            $table->string('academic_year');
            $table->uuid('homeroom_teacher_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table): void {
            $table->id();
            $table->string('nis')->unique();
            $table->string('nisn')->nullable()->unique();
            $table->string('full_name');
            $table->string('gender')->nullable();
            $table->foreignId('class_id')->nullable();
            $table->string('status')->default('aktif');
            $table->timestamps();
        });

        Schema::create('violation_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->integer('points')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('violation_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id');
            $table->foreignId('category_id');
            $table->uuid('reported_by')->nullable();
            $table->foreignId('inspection_id')->nullable();
            $table->integer('points_awarded')->nullable();
            $table->timestampTz('occurred_at');
            $table->text('description')->nullable();
            $table->string('status')->default('menunggu');
            $table->uuid('verified_by')->nullable();
            $table->timestampTz('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('confiscated_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id');
            $table->foreignId('report_id')->nullable();
            $table->string('item_name');
            $table->text('description')->nullable();
            $table->uuid('confiscated_by')->nullable();
            $table->timestampTz('confiscated_at');
            $table->string('status')->default('disita');
            $table->timestampTz('returned_at')->nullable();
            $table->string('returned_to')->nullable();
            $table->timestamps();
        });

        Schema::create('student_inspections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id');
            $table->uuid('inspected_by');
            $table->timestampTz('occurred_at');
            $table->string('location')->nullable();
            $table->text('notes')->nullable();
            $table->string('status')->default('menunggu');
            $table->timestamps();
        });

        Schema::create('student_inspection_findings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('inspection_id');
            $table->string('criterion_key');
            $table->string('criterion_label');
            $table->boolean('is_compliant');
            $table->text('details')->nullable();
            $table->integer('points')->default(0);
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('student_inspection_evidence', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('inspection_id');
            $table->string('storage_path');
            $table->string('original_name');
            $table->string('mime_type');
            $table->integer('file_size');
            $table->uuid('uploaded_by');
            $table->timestamp('created_at')->nullable();
        });

        DB::table('profiles')->insert([
            ['id' => self::ADMIN_ID, 'email' => 'admin@example.test', 'full_name' => 'Admin SIPELTA', 'role' => 'admin', 'is_active' => true],
            ['id' => self::TEACHER_ID, 'email' => 'guru@example.test', 'full_name' => 'Guru SIPELTA', 'role' => 'guru', 'is_active' => true],
            ['id' => self::OSIS_ID, 'email' => 'osis@example.test', 'full_name' => 'OSIS SIPELTA', 'role' => 'osis', 'is_active' => true],
        ]);
        DB::table('classes')->insert([
            'id' => 1,
            'name' => 'X-1',
            'grade' => 10,
            'academic_year' => '2025/2026',
            'is_active' => true,
        ]);
        DB::table('students')->insert([
            'id' => 1,
            'nis' => '12345',
            'nisn' => '1234567890',
            'full_name' => 'Siswa Contoh',
            'gender' => 'P',
            'class_id' => 1,
            'status' => 'aktif',
        ]);
        DB::table('violation_categories')->insert([
            'id' => 1,
            'name' => 'Terlambat',
            'points' => 10,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_view_and_manage_students_from_database(): void
    {
        $this->withSession($this->sessionData(self::ADMIN_ID, 'admin'))
            ->get('/data-master')
            ->assertOk()
            ->assertSee('Siswa Contoh')
            ->assertSee('X-1');

        $this->withSession($this->sessionData(self::ADMIN_ID, 'admin'))
            ->post('/data-master/siswa', [
                'nis' => '67890',
                'nisn' => '',
                'full_name' => 'Siswa Baru',
                'gender' => 'L',
                'class_id' => 1,
                'status' => 'aktif',
            ])
            ->assertRedirect('/data-master');

        $this->assertDatabaseHas('students', [
            'nis' => '67890',
            'full_name' => 'Siswa Baru',
            'class_id' => 1,
        ]);
    }

    public function test_teacher_report_is_saved_and_can_be_verified(): void
    {
        $this->withSession($this->sessionData(self::TEACHER_ID, 'guru'))
            ->post('/laporan', [
                'student_id' => 1,
                'category_id' => 1,
                'description' => 'Datang terlambat',
            ])
            ->assertRedirect();

        $report = DB::table('violation_reports')->where('student_id', 1)->first();
        $this->assertNotNull($report);
        $this->assertSame(self::TEACHER_ID, $report->reported_by);
        $this->assertSame('menunggu', $report->status);

        $this->withSession($this->sessionData(self::ADMIN_ID, 'admin'))
            ->patch("/laporan/{$report->id}/verifikasi", ['status' => 'terverifikasi'])
            ->assertRedirect();

        $this->assertDatabaseHas('violation_reports', [
            'id' => $report->id,
            'status' => 'terverifikasi',
            'verified_by' => self::ADMIN_ID,
        ]);
        $this->assertDatabaseHas('disciplinary_actions', [
            'report_id' => $report->id,
            'action_type' => 'terverifikasi',
            'action_by' => self::ADMIN_ID,
        ]);
    }

    public function test_teacher_can_record_and_return_a_confiscated_item(): void
    {
        $this->withSession($this->sessionData(self::TEACHER_ID, 'guru'))
            ->post('/barang-sitaan', [
                'student_id' => 1,
                'item_name' => 'Barang Contoh',
                'description' => 'Dicatat saat pemeriksaan',
            ])
            ->assertRedirect();

        $item = DB::table('confiscated_items')->where('student_id', 1)->first();
        $this->assertNotNull($item);
        $this->assertSame('disita', $item->status);

        $this->withSession($this->sessionData(self::TEACHER_ID, 'guru'))
            ->patch("/barang-sitaan/{$item->id}/kembali", ['returned_to' => 'Orang tua siswa'])
            ->assertRedirect();

        $this->assertDatabaseHas('confiscated_items', [
            'id' => $item->id,
            'status' => 'dikembalikan',
            'returned_to' => 'Orang tua siswa',
        ]);
    }

    public function test_non_admin_cannot_manage_master_students(): void
    {
        $this->withSession($this->sessionData(self::TEACHER_ID, 'guru'))
            ->get('/data-master/siswa/tambah')
            ->assertForbidden();
    }

    public function test_dashboards_render_database_backed_pages_for_each_role(): void
    {
        $this->withSession($this->sessionData(self::ADMIN_ID, 'admin'))
            ->get('/admin')
            ->assertOk()
            ->assertSee('Total Pelanggaran');

        $this->withSession($this->sessionData(self::TEACHER_ID, 'guru'))
            ->get('/guru')
            ->assertOk()
            ->assertSee('Catat Laporan Pelanggaran')
            ->assertSee('Siswa Contoh');

        $this->withSession($this->sessionData(self::OSIS_ID, 'osis'))
            ->get('/osis')
            ->assertOk()
            ->assertSee('Riwayat Laporan Saya')
            ->assertSee('Checklist kerapihan');

        $this->withSession($this->sessionData(self::OSIS_ID, 'osis'))
            ->get('/guru')
            ->assertForbidden();
    }

    public function test_all_role_layouts_offer_logout_and_logout_clears_the_application_session(): void
    {
        $rolePages = [
            [self::ADMIN_ID, 'admin', '/admin'],
            [self::TEACHER_ID, 'guru', '/guru'],
            [self::OSIS_ID, 'osis', '/osis'],
        ];

        foreach ($rolePages as [$id, $role, $url]) {
            $this->withSession($this->sessionData($id, $role))
                ->get($url)
                ->assertOk()
                ->assertSee('action="'.route('logout').'"', false)
                ->assertSee('data-logout-form', false)
                ->assertSee('name="_token"', false);
        }

        $this->withSession($this->sessionData(self::TEACHER_ID, 'guru'))
            ->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionMissing('supabase_user');
    }

    public function test_role_subpages_render_database_records_and_real_actions(): void
    {
        $this->withSession($this->sessionData(self::TEACHER_ID, 'guru'))
            ->post('/laporan', [
                'student_id' => 1,
                'category_id' => 1,
                'description' => 'Catatan untuk verifikasi',
            ])
            ->assertRedirect();
        $reportId = DB::table('violation_reports')->value('id');

        $this->withSession($this->sessionData(self::TEACHER_ID, 'guru'))
            ->get('/guru/catat-keterlambatan')
            ->assertOk()
            ->assertSee('Siswa Contoh')
            ->assertSee('action="'.route('reports.store').'"', false);

        $this->withSession($this->sessionData(self::TEACHER_ID, 'guru'))
            ->get('/guru/periksa-barang')
            ->assertOk()
            ->assertSee('Barang Sitaan')
            ->assertSee('action="'.route('confiscated-items.store').'"', false);

        $this->withSession($this->sessionData(self::TEACHER_ID, 'guru'))
            ->get('/guru/verifikasi-laporan')
            ->assertOk()
            ->assertSee('Verifikasi Laporan Kerapihan')
            ->assertSee('action="'.route('reports.verify', $reportId).'"', false);

        $this->withSession($this->sessionData(self::TEACHER_ID, 'guru'))
            ->get('/guru/riwayat-pelanggaran')
            ->assertOk()
            ->assertSee('Total Pelanggaran Terekam');

        $this->withSession($this->sessionData(self::OSIS_ID, 'osis'))
            ->get('/osis?page=periksa-kerapihan')
            ->assertOk()
            ->assertSee('name="findings[uniform]"', false)
            ->assertSee('action="'.route('inspections.store').'"', false);

        $this->withSession($this->sessionData(self::OSIS_ID, 'osis'))
            ->get('/osis?page=riwayat-laporan')
            ->assertOk()
            ->assertSee('Daftar Riwayat Pemeriksaan');
    }

    public function test_session_redirects_to_the_dashboard_after_database_role_changes(): void
    {
        DB::table('profiles')->where('id', self::TEACHER_ID)->update(['role' => 'admin']);

        $this->withSession($this->sessionData(self::TEACHER_ID, 'guru'))
            ->get('/guru')
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_can_manage_classes_and_violation_categories(): void
    {
        $this->withSession($this->sessionData(self::ADMIN_ID, 'admin'))
            ->post('/data-master/classes', [
                'name' => 'XI-2',
                'grade' => 11,
                'academic_year' => '2025/2026',
                'homeroom_teacher_id' => self::TEACHER_ID,
                'is_active' => 1,
            ])
            ->assertRedirect(route('data-master', ['tab' => 'classes']));

        $classId = DB::table('classes')->where('name', 'XI-2')->value('id');
        $this->assertDatabaseHas('classes', [
            'name' => 'XI-2',
            'grade' => 11,
            'homeroom_teacher_id' => self::TEACHER_ID,
        ]);
        $this->withSession($this->sessionData(self::ADMIN_ID, 'admin'))
            ->put(route('master-data.update', ['entity' => 'classes', 'id' => $classId]), [
                'name' => 'XI-2A',
                'grade' => 11,
                'academic_year' => '2025/2026',
                'homeroom_teacher_id' => self::TEACHER_ID,
                'is_active' => 1,
            ])
            ->assertRedirect(route('data-master', ['tab' => 'classes']));
        $this->withSession($this->sessionData(self::ADMIN_ID, 'admin'))
            ->delete(route('master-data.destroy', ['entity' => 'classes', 'id' => $classId]))
            ->assertRedirect(route('data-master', ['tab' => 'classes']));
        $this->assertDatabaseHas('classes', ['id' => $classId, 'name' => 'XI-2A', 'is_active' => false]);

        $this->withSession($this->sessionData(self::ADMIN_ID, 'admin'))
            ->post('/data-master/categories', [
                'name' => 'Atribut Tidak Lengkap',
                'description' => 'Pelanggaran atribut sekolah',
                'points' => 5,
                'is_active' => 1,
            ])
            ->assertRedirect(route('data-master', ['tab' => 'categories']));

        $categoryId = DB::table('violation_categories')->where('name', 'Atribut Tidak Lengkap')->value('id');
        $this->assertDatabaseHas('violation_categories', [
            'name' => 'Atribut Tidak Lengkap',
            'points' => 5,
        ]);
        $this->withSession($this->sessionData(self::ADMIN_ID, 'admin'))
            ->put(route('master-data.update', ['entity' => 'categories', 'id' => $categoryId]), [
                'name' => 'Atribut Tidak Lengkap',
                'description' => 'Aturan atribut sekolah',
                'points' => 8,
                'is_active' => 1,
            ])
            ->assertRedirect(route('data-master', ['tab' => 'categories']));
        $this->withSession($this->sessionData(self::ADMIN_ID, 'admin'))
            ->delete(route('master-data.destroy', ['entity' => 'categories', 'id' => $categoryId]))
            ->assertRedirect(route('data-master', ['tab' => 'categories']));
        $this->assertDatabaseHas('violation_categories', ['id' => $categoryId, 'points' => 8, 'is_active' => false]);
    }

    public function test_demo_seeder_is_idempotent_and_creates_crud_sample_data(): void
    {
        $this->seed(DemoDataSeeder::class);
        $this->seed(DemoDataSeeder::class);

        $this->assertSame(3, DB::table('classes')->where('academic_year', '2026/2027')->count());
        $this->assertSame(6, DB::table('students')->where('nis', 'like', 'DEMO26%')->count());
        $this->assertSame(4, DB::table('violation_categories')->where('name', 'like', 'DEMO - %')->count());
        $this->assertSame(4, DB::table('violation_reports')->where('description', 'like', 'DEMO SIPELTA - Laporan%')
            ->orWhere('description', 'DEMO SIPELTA - Laporan hasil inspeksi OSIS')
            ->count());
        $this->assertSame(2, DB::table('confiscated_items')->where('item_name', 'like', 'Barang demo - %')->count());
        $this->assertSame(1, DB::table('student_inspections')->where('notes', 'DEMO SIPELTA - Inspeksi untuk uji coba OSIS')->count());
        $this->assertSame(7, DB::table('student_inspection_findings')->count());
    }

    public function test_admin_can_create_auth_users_through_server_side_admin_api(): void
    {
        config([
            'services.supabase.url' => 'https://supabase.example.test',
            'services.supabase.service_role_key' => 'server-only-test-key',
        ]);
        Http::fake([
            'https://supabase.example.test/auth/v1/admin/users' => Http::response(['id' => '00000000-0000-4000-8000-000000000004'], 201),
        ]);

        $this->withSession($this->sessionData(self::ADMIN_ID, 'admin'))
            ->post('/data-master/users', [
                'email' => 'new-teacher@example.test',
                'full_name' => 'Guru Baru',
                'role' => 'guru',
                'password' => 'A-strong-test-password',
            ])
            ->assertRedirect(route('data-master', ['tab' => 'users']));

        $this->assertDatabaseHas('profiles', [
            'id' => '00000000-0000-4000-8000-000000000004',
            'email' => 'new-teacher@example.test',
            'role' => 'guru',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_edit_uuid_profiles_and_cannot_deactivate_self(): void
    {
        $editUrl = route('master-data.edit', ['entity' => 'users', 'id' => self::TEACHER_ID]);

        $this->withSession($this->sessionData(self::ADMIN_ID, 'admin'))
            ->get($editUrl)
            ->assertOk()
            ->assertSee('guru@example.test');

        $this->withSession($this->sessionData(self::ADMIN_ID, 'admin'))
            ->put(route('master-data.update', ['entity' => 'users', 'id' => self::TEACHER_ID]), [
                'email' => 'guru@example.test',
                'full_name' => 'Guru Diperbarui',
                'role' => 'guru',
                'is_active' => 1,
                'password' => '',
            ])
            ->assertRedirect(route('data-master', ['tab' => 'users']));

        $this->assertDatabaseHas('profiles', [
            'id' => self::TEACHER_ID,
            'full_name' => 'Guru Diperbarui',
            'is_active' => true,
        ]);

        $this->withSession($this->sessionData(self::ADMIN_ID, 'admin'))
            ->delete(route('master-data.destroy', ['entity' => 'users', 'id' => self::TEACHER_ID]))
            ->assertRedirect(route('data-master', ['tab' => 'users']));
        $this->assertDatabaseHas('profiles', ['id' => self::TEACHER_ID, 'is_active' => false]);

        $this->withSession($this->sessionData(self::ADMIN_ID, 'admin'))
            ->put(route('master-data.update', ['entity' => 'users', 'id' => self::ADMIN_ID]), [
                'email' => 'admin@example.test',
                'full_name' => 'Admin SIPELTA',
                'role' => 'admin',
                'is_active' => 0,
                'password' => '',
            ])
            ->assertSessionHasErrors('is_active');

        $this->assertDatabaseHas('profiles', [
            'id' => self::ADMIN_ID,
            'is_active' => true,
        ]);
    }

    public function test_login_redirect_uses_the_role_stored_in_the_database(): void
    {
        config([
            'services.supabase.url' => 'https://supabase.example.test',
            'services.supabase.anon_key' => 'public-test-key',
        ]);
        Http::fake([
            'https://supabase.example.test/auth/v1/user' => Http::sequence()
                ->push(['id' => self::ADMIN_ID], 200)
                ->push(['id' => self::TEACHER_ID], 200)
                ->push(['id' => self::OSIS_ID], 200),
        ]);

        $this->postJson('/auth/session', ['access_token' => 'admin-token'])
            ->assertOk()
            ->assertJsonPath('redirect', route('admin.dashboard'));

        $this->postJson('/auth/session', ['access_token' => 'teacher-token'])
            ->assertOk()
            ->assertJsonPath('redirect', route('guru.dashboard'));

        $this->postJson('/auth/session', ['access_token' => 'osis-token'])
            ->assertOk()
            ->assertJsonPath('redirect', route('osis.dashboard'));
    }

    public function test_osis_inspection_saves_findings_and_routes_it_to_teacher_verification(): void
    {
        $findings = array_fill_keys(['uniform', 'attributes', 'belt', 'shoes', 'hair', 'nails', 'accessories'], 'sesuai');
        $findings['uniform'] = 'tidak_sesuai';
        $findings['shoes'] = 'tidak_sesuai';

        $this->withSession($this->sessionData(self::OSIS_ID, 'osis'))
            ->post('/osis/inspeksi', [
                'student_id' => 1,
                'category_id' => 1,
                'occurred_at' => now()->format('Y-m-d H:i:s'),
                'location' => 'Gerbang Barat',
                'notes' => 'Pemeriksaan pagi',
                'findings' => $findings,
                'finding_notes' => ['uniform' => 'Baju dikeluarkan', 'shoes' => 'Kaos kaki tidak standar'],
            ])
            ->assertRedirect(route('osis.dashboard'));

        $inspection = DB::table('student_inspections')->where('inspected_by', self::OSIS_ID)->first();
        $this->assertNotNull($inspection);
        $this->assertSame('menunggu', $inspection->status);
        $this->assertDatabaseHas('student_inspection_findings', [
            'inspection_id' => $inspection->id,
            'criterion_key' => 'uniform',
            'is_compliant' => false,
            'points' => 10,
        ]);
        $this->assertDatabaseHas('violation_reports', [
            'inspection_id' => $inspection->id,
            'reported_by' => self::OSIS_ID,
            'points_awarded' => 20,
            'status' => 'menunggu',
        ]);

        $this->withSession($this->sessionData(self::OSIS_ID, 'osis'))
            ->put("/osis/inspeksi/{$inspection->id}", [
                'occurred_at' => now()->subMinutes(5)->format('Y-m-d H:i:s'),
                'location' => 'Pos Lapangan',
                'notes' => 'Catatan hasil perbaikan',
            ])
            ->assertRedirect(route('osis.dashboard', ['page' => 'periksa-kerapihan']));

        $this->assertDatabaseHas('student_inspections', [
            'id' => $inspection->id,
            'location' => 'Pos Lapangan',
            'notes' => 'Catatan hasil perbaikan',
        ]);
        $this->assertDatabaseHas('violation_reports', [
            'inspection_id' => $inspection->id,
            'description' => 'Catatan hasil perbaikan',
        ]);

        $this->withSession($this->sessionData(self::TEACHER_ID, 'guru'))
            ->patch('/laporan/'.DB::table('violation_reports')->where('inspection_id', $inspection->id)->value('id').'/verifikasi', [
                'status' => 'terverifikasi',
                'notes' => 'Sudah ditinjau',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('student_inspections', [
            'id' => $inspection->id,
            'status' => 'terverifikasi',
        ]);
    }

    private function sessionData(string $id, string $role): array
    {
        return [
            'supabase_user' => [
                'id' => $id,
                'full_name' => $role === 'admin' ? 'Admin SIPELTA' : 'Guru SIPELTA',
                'role' => $role,
            ],
        ];
    }
}

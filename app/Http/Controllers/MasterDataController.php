<?php

namespace App\Http\Controllers;

use App\Services\SupabaseAdminAuth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MasterDataController extends Controller
{
    public function create(string $entity)
    {
        $this->assertEntity($entity);

        return view('dashboard.master-form', [
            'entity' => $entity,
            'record' => null,
            'teachers' => $entity === 'classes' ? $this->teachers() : collect(),
        ]);
    }

    public function edit(string $entity, string $id)
    {
        $this->assertEntity($entity);
        $this->assertId($entity, $id);

        $record = DB::table($this->table($entity))->where('id', $id)->firstOrFail();

        return view('dashboard.master-form', [
            'entity' => $entity,
            'record' => $record,
            'teachers' => $entity === 'classes' ? $this->teachers($record->homeroom_teacher_id) : collect(),
        ]);
    }

    public function store(Request $request, string $entity, SupabaseAdminAuth $supabase): RedirectResponse
    {
        $this->assertEntity($entity);

        return match ($entity) {
            'users' => $this->storeUser($request, $supabase),
            'classes' => $this->storeClass($request),
            'categories' => $this->storeCategory($request),
        };
    }

    public function update(Request $request, string $entity, string $id, SupabaseAdminAuth $supabase): RedirectResponse
    {
        $this->assertEntity($entity);
        $this->assertId($entity, $id);

        return match ($entity) {
            'users' => $this->updateUser($request, $id, $supabase),
            'classes' => $this->updateClass($request, $id),
            'categories' => $this->updateCategory($request, $id),
        };
    }

    public function destroy(string $entity, string $id): RedirectResponse
    {
        $this->assertEntity($entity);
        $this->assertId($entity, $id);

        return match ($entity) {
            'users' => $this->deactivateUser($id),
            'classes' => $this->deactivateClass($id),
            'categories' => $this->deactivateCategory($id),
        };
    }

    private function storeUser(Request $request, SupabaseAdminAuth $supabase): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255', 'unique:profiles,email'],
            'full_name' => ['required', 'string', 'max:255'],
            'role' => ['required', Rule::in(['admin', 'guru', 'osis'])],
            'password' => ['required', 'string', 'min:8', 'max:72'],
        ]);

        if (! $supabase->configured()) {
            return back()->withInput()->withErrors([
                'email' => 'Tambahkan SUPABASE_SERVICE_ROLE_KEY di .env server untuk membuat akun login baru.',
            ]);
        }

        $response = $supabase->createUser(
            $validated['email'],
            $validated['password'],
            $validated['full_name']
        );

        if (! $response->successful()) {
            return back()->withInput()->withErrors([
                'email' => 'Supabase Auth gagal membuat akun (HTTP '.$response->status().').',
            ]);
        }

        $id = $response->json('id');

        if (! is_string($id) || ! Str::isUuid($id)) {
            return back()->withInput()->withErrors([
                'email' => 'Supabase Auth membuat akun tetapi tidak mengembalikan ID pengguna yang valid.',
            ]);
        }

        DB::table('profiles')->updateOrInsert(
            ['id' => $id],
            [
                'email' => $validated['email'],
                'full_name' => $validated['full_name'],
                'role' => $validated['role'],
                'is_active' => true,
                'updated_at' => now(),
            ]
        );

        return $this->redirectTo('users')->with('status', 'Akun berhasil dibuat dan perannya tersimpan.');
    }

    private function updateUser(Request $request, string $id, SupabaseAdminAuth $supabase): RedirectResponse
    {
        $profile = DB::table('profiles')->where('id', $id)->firstOrFail();
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('profiles', 'email')->ignore($id, 'id')],
            'full_name' => ['required', 'string', 'max:255'],
            'role' => ['required', Rule::in(['admin', 'guru', 'osis'])],
            'is_active' => ['required', 'boolean'],
            'password' => ['nullable', 'string', 'min:8', 'max:72'],
        ]);

        if ($id === session('supabase_user.id') && ! $validated['is_active']) {
            return back()->withInput()->withErrors([
                'is_active' => 'Akun yang sedang digunakan tidak dapat dinonaktifkan sendiri.',
            ]);
        }

        if (
            $profile->role === 'admin'
            && $profile->is_active
            && ($validated['role'] !== 'admin' || ! $validated['is_active'])
            && DB::table('profiles')->where('role', 'admin')->where('is_active', true)->count() <= 1
        ) {
            return back()->withInput()->withErrors([
                'role' => 'Setidaknya satu akun admin aktif harus dipertahankan.',
            ]);
        }

        $authUpdates = [];

        if ($validated['email'] !== $profile->email) {
            $authUpdates['email'] = $validated['email'];
            $authUpdates['email_confirm'] = true;
        }

        if (! empty($validated['password'])) {
            $authUpdates['password'] = $validated['password'];
        }

        if ($authUpdates !== []) {
            if (! $supabase->configured()) {
                return back()->withInput()->withErrors([
                    'email' => 'Tambahkan SUPABASE_SERVICE_ROLE_KEY di .env server untuk mengubah email atau kata sandi akun.',
                ]);
            }

            $response = $supabase->updateUser($id, $authUpdates);

            if (! $response->successful()) {
                return back()->withInput()->withErrors([
                    'email' => 'Supabase Auth gagal memperbarui kredensial (HTTP '.$response->status().').',
                ]);
            }
        }

        DB::table('profiles')->where('id', $id)->update([
            'email' => $validated['email'],
            'full_name' => $validated['full_name'],
            'role' => $validated['role'],
            'is_active' => (bool) $validated['is_active'],
            'updated_at' => now(),
        ]);

        return $this->redirectTo('users')->with('status', 'Data akun berhasil diperbarui.');
    }

    private function deactivateUser(string $id): RedirectResponse
    {
        $profile = DB::table('profiles')->where('id', $id)->firstOrFail();

        if ($id === session('supabase_user.id')) {
            return back()->withErrors(['user' => 'Akun yang sedang digunakan tidak dapat dinonaktifkan sendiri.']);
        }

        if ($profile->role === 'admin' && $profile->is_active) {
            $activeAdmins = DB::table('profiles')->where('role', 'admin')->where('is_active', true)->count();

            if ($activeAdmins <= 1) {
                return back()->withErrors(['user' => 'Setidaknya satu akun admin aktif harus dipertahankan.']);
            }
        }

        DB::table('profiles')->where('id', $id)->update([
            'is_active' => false,
            'updated_at' => now(),
        ]);

        return $this->redirectTo('users')->with('status', 'Akun dinonaktifkan.');
    }

    private function storeClass(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->classRules());

        DB::table('classes')->insert([
            ...$this->classData($validated),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $this->redirectTo('classes')->with('status', 'Kelas berhasil ditambahkan.');
    }

    private function updateClass(Request $request, string $id): RedirectResponse
    {
        $class = DB::table('classes')->where('id', $id)->firstOrFail();
        $validated = $request->validate($this->classRules((int) $id, $class->homeroom_teacher_id));

        DB::table('classes')->where('id', $id)->update([
            ...$this->classData($validated),
            'updated_at' => now(),
        ]);

        return $this->redirectTo('classes')->with('status', 'Data kelas berhasil diperbarui.');
    }

    private function deactivateClass(string $id): RedirectResponse
    {
        DB::table('classes')->where('id', $id)->firstOrFail();
        DB::table('classes')->where('id', $id)->update(['is_active' => false, 'updated_at' => now()]);

        return $this->redirectTo('classes')->with('status', 'Kelas dinonaktifkan. Riwayat dan relasi siswa tetap tersimpan.');
    }

    private function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->categoryRules());

        DB::table('violation_categories')->insert([
            ...$this->categoryData($validated),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $this->redirectTo('categories')->with('status', 'Kategori pelanggaran berhasil ditambahkan.');
    }

    private function updateCategory(Request $request, string $id): RedirectResponse
    {
        DB::table('violation_categories')->where('id', $id)->firstOrFail();
        $validated = $request->validate($this->categoryRules((int) $id));

        DB::table('violation_categories')->where('id', $id)->update([
            ...$this->categoryData($validated),
            'updated_at' => now(),
        ]);

        return $this->redirectTo('categories')->with('status', 'Kategori pelanggaran berhasil diperbarui.');
    }

    private function deactivateCategory(string $id): RedirectResponse
    {
        DB::table('violation_categories')->where('id', $id)->firstOrFail();
        DB::table('violation_categories')->where('id', $id)->update(['is_active' => false, 'updated_at' => now()]);

        return $this->redirectTo('categories')->with('status', 'Kategori dinonaktifkan. Laporan lama tetap tersimpan.');
    }

    private function classRules(?int $id = null, ?string $existingTeacher = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('classes', 'name')->where('academic_year', request('academic_year'))->ignore($id)],
            'grade' => ['nullable', 'integer', 'between:10,12'],
            'academic_year' => ['required', 'string', 'max:20'],
            'homeroom_teacher_id' => [
                'nullable',
                Rule::exists('profiles', 'id')->where(function ($query) use ($existingTeacher): void {
                    $query->where('role', 'guru')->where(function ($activeQuery) use ($existingTeacher): void {
                        $activeQuery->where('is_active', true);
                        if ($existingTeacher) {
                            $activeQuery->orWhere('id', $existingTeacher);
                        }
                    });
                }),
            ],
            'is_active' => ['required', 'boolean'],
        ];
    }

    private function classData(array $validated): array
    {
        return [
            'name' => $validated['name'],
            'grade' => $validated['grade'] ?? null,
            'academic_year' => $validated['academic_year'],
            'homeroom_teacher_id' => $validated['homeroom_teacher_id'] ?? null,
            'is_active' => (bool) $validated['is_active'],
        ];
    }

    private function categoryRules(?int $id = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('violation_categories', 'name')->ignore($id)],
            'description' => ['nullable', 'string', 'max:5000'],
            'points' => ['required', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    private function categoryData(array $validated): array
    {
        return [
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'points' => $validated['points'],
            'is_active' => (bool) $validated['is_active'],
        ];
    }

    private function teachers(?string $selectedTeacher = null)
    {
        return DB::table('profiles')
            ->where('role', 'guru')
            ->where(function ($query) use ($selectedTeacher): void {
                $query->where('is_active', true);
                if ($selectedTeacher) {
                    $query->orWhere('id', $selectedTeacher);
                }
            })
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'is_active']);
    }

    private function assertEntity(string $entity): void
    {
        abort_unless(in_array($entity, ['users', 'classes', 'categories'], true), 404);
    }

    private function assertId(string $entity, string $id): void
    {
        abort_unless(
            $entity === 'users' ? Str::isUuid($id) : ctype_digit($id),
            404
        );
    }

    private function table(string $entity): string
    {
        return match ($entity) {
            'users' => 'profiles',
            'classes' => 'classes',
            'categories' => 'violation_categories',
        };
    }

    private function redirectTo(string $entity): RedirectResponse
    {
        return redirect()->route('data-master', ['tab' => $entity]);
    }
}

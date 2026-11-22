<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentController extends Controller
{
    public function create()
    {
        return view('dashboard.students.form', [
            'student' => null,
            'classes' => $this->activeClasses(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());

        DB::table('students')->insert($this->studentData($validated));

        return redirect()->route('data-master')->with('status', 'Data siswa berhasil ditambahkan.');
    }

    public function edit(string $student)
    {
        return view('dashboard.students.form', [
            'student' => DB::table('students')->where('id', $student)->firstOrFail(),
            'classes' => $this->activeClasses(),
        ]);
    }

    public function update(Request $request, string $student): RedirectResponse
    {
        $validated = $request->validate($this->rules((int) $student));

        $updated = DB::table('students')
            ->where('id', $student)
            ->update($this->studentData($validated));

        if ($updated === 0 && ! DB::table('students')->where('id', $student)->exists()) {
            abort(404);
        }

        return redirect()->route('data-master')->with('status', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(string $student): RedirectResponse
    {
        abort_unless(DB::table('students')->where('id', $student)->exists(), 404);

        $hasReports = DB::table('violation_reports')->where('student_id', $student)->exists();
        $hasConfiscatedItems = DB::table('confiscated_items')->where('student_id', $student)->exists();

        if ($hasReports || $hasConfiscatedItems) {
            return back()->withErrors([
                'student' => 'Siswa memiliki riwayat laporan atau barang sitaan dan tidak dapat dihapus. Ubah statusnya menjadi nonaktif.',
            ]);
        }

        $deleted = DB::table('students')->where('id', $student)->delete();

        if ($deleted === 0) {
            abort(404);
        }

        return redirect()->route('data-master')->with('status', 'Data siswa berhasil dihapus.');
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['nis', 'nisn', 'full_name', 'gender', 'class_id', 'status']);
            fclose($output);
        }, 'template-siswa.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');

        if ($handle === false) {
            throw ValidationException::withMessages(['file' => 'File CSV tidak dapat dibaca.']);
        }

        $headers = fgetcsv($handle);
        $expectedHeaders = ['nis', 'nisn', 'full_name', 'gender', 'class_id', 'status'];

        if ($headers !== $expectedHeaders) {
            fclose($handle);
            throw ValidationException::withMessages([
                'file' => 'Header CSV harus berurutan: '.implode(', ', $expectedHeaders).'.',
            ]);
        }

        $imported = 0;

        try {
            DB::transaction(function () use ($handle, $expectedHeaders, &$imported): void {
                $line = 1;

                while (($row = fgetcsv($handle)) !== false) {
                    $line++;

                    if ($row === [null] || $row === []) {
                        continue;
                    }

                    if (count($row) !== count($expectedHeaders)) {
                        throw ValidationException::withMessages([
                            'file' => "Format CSV tidak valid pada baris {$line}.",
                        ]);
                    }

                    $data = array_combine($expectedHeaders, array_map(
                        static fn ($value) => is_string($value) ? trim($value) : $value,
                        $row
                    ));
                    $data['nisn'] = $data['nisn'] === '' ? null : $data['nisn'];
                    $data['class_id'] = $data['class_id'] === '' ? null : $data['class_id'];

                    $validator = Validator::make($data, $this->rules());

                    if ($validator->fails()) {
                        throw ValidationException::withMessages([
                            'file' => "Baris {$line}: ".$validator->errors()->first(),
                        ]);
                    }

                    DB::table('students')->insert($this->studentData($validator->validated()));
                    $imported++;
                }
            });
        } finally {
            fclose($handle);
        }

        return redirect()->route('data-master')
            ->with('status', "{$imported} data siswa berhasil diimpor.");
    }

    private function activeClasses()
    {
        return DB::table('classes')
            ->where('is_active', true)
            ->orderBy('grade')
            ->orderBy('name')
            ->get(['id', 'name', 'grade', 'academic_year']);
    }

    private function rules(?int $studentId = null): array
    {
        return [
            'nis' => ['required', 'string', 'max:255', Rule::unique('students', 'nis')->ignore($studentId)],
            'nisn' => ['nullable', 'string', 'max:255', Rule::unique('students', 'nisn')->ignore($studentId)],
            'full_name' => ['required', 'string', 'max:255'],
            'gender' => ['nullable', Rule::in(['L', 'P'])],
            'class_id' => ['nullable', 'integer', Rule::exists('classes', 'id')],
            'status' => ['required', Rule::in(['aktif', 'nonaktif', 'lulus'])],
        ];
    }

    private function studentData(array $validated): array
    {
        return [
            'nis' => $validated['nis'],
            'nisn' => $validated['nisn'] ?? null,
            'full_name' => $validated['full_name'],
            'gender' => $validated['gender'] ?? null,
            'class_id' => $validated['class_id'] ?? null,
            'status' => $validated['status'],
            'updated_at' => now(),
        ];
    }
}

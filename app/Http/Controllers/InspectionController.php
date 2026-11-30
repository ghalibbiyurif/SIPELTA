<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InspectionController extends Controller
{
    private const CHECKLIST = [
        'uniform' => 'Seragam (baju & celana/rok)',
        'attributes' => 'Atribut sekolah (dasi, topi, badge, lokasi)',
        'belt' => 'Ikat pinggang',
        'shoes' => 'Sepatu & kaos kaki',
        'hair' => 'Rambut',
        'nails' => 'Kuku',
        'accessories' => 'Aksesori',
    ];

    public function store(Request $request): RedirectResponse
    {
        $checklistRules = [];
        foreach (array_keys(self::CHECKLIST) as $key) {
            $checklistRules["findings.{$key}"] = ['required', Rule::in(['sesuai', 'tidak_sesuai'])];
            $checklistRules["finding_notes.{$key}"] = ['nullable', 'string', 'max:1000'];
        }

        $validated = $request->validate([
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')->where('status', 'aktif')],
            'category_id' => ['required', 'integer', Rule::exists('violation_categories', 'id')->where('is_active', true)],
            'occurred_at' => ['required', 'date'],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'findings' => ['required', 'array:uniform,attributes,belt,shoes,hair,nails,accessories'],
            'finding_notes' => ['nullable', 'array:uniform,attributes,belt,shoes,hair,nails,accessories'],
            'evidence' => ['nullable', 'array', 'max:3'],
            'evidence.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            ...$checklistRules,
        ]);

        $failedCount = collect($validated['findings'])
            ->filter(fn (string $finding): bool => $finding === 'tidak_sesuai')
            ->count();
        $category = DB::table('violation_categories')->where('id', $validated['category_id'])->firstOrFail();
        $inspectedBy = $request->session()->get('supabase_user.id');
        $storedPaths = [];

        try {
            DB::transaction(function () use ($validated, $category, $failedCount, $inspectedBy, $request, &$storedPaths): void {
                $inspectionId = DB::table('student_inspections')->insertGetId([
                    'student_id' => $validated['student_id'],
                    'inspected_by' => $inspectedBy,
                    'occurred_at' => $validated['occurred_at'],
                    'location' => $validated['location'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                    'status' => $failedCount > 0 ? 'menunggu' : 'terverifikasi',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach (self::CHECKLIST as $key => $label) {
                    $isCompliant = $validated['findings'][$key] === 'sesuai';
                    DB::table('student_inspection_findings')->insert([
                        'inspection_id' => $inspectionId,
                        'criterion_key' => $key,
                        'criterion_label' => $label,
                        'is_compliant' => $isCompliant,
                        'details' => $validated['finding_notes'][$key] ?? null,
                        'points' => $isCompliant ? 0 : (int) $category->points,
                        'created_at' => now(),
                    ]);
                }

                foreach ($request->file('evidence', []) as $file) {
                    $path = Storage::disk('local')->putFile('inspection-evidence', $file);

                    if (! $path) {
                        throw new RuntimeException('Bukti inspeksi gagal disimpan.');
                    }

                    $storedPaths[] = $path;
                    DB::table('student_inspection_evidence')->insert([
                        'inspection_id' => $inspectionId,
                        'storage_path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                        'file_size' => $file->getSize(),
                        'uploaded_by' => $inspectedBy,
                        'created_at' => now(),
                    ]);
                }

                if ($failedCount > 0) {
                    DB::table('violation_reports')->insert([
                        'student_id' => $validated['student_id'],
                        'category_id' => $validated['category_id'],
                        'reported_by' => $inspectedBy,
                        'inspection_id' => $inspectionId,
                        'points_awarded' => $failedCount * (int) $category->points,
                        'occurred_at' => $validated['occurred_at'],
                        'description' => $validated['notes'] ?? 'Laporan inspeksi kerapihan OSIS.',
                        'status' => 'menunggu',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);
            throw $exception;
        }

        return redirect()->route('osis.dashboard')
            ->with('status', $failedCount > 0
                ? 'Inspeksi terkirim ke antrean verifikasi Guru Piket/ BK.'
                : 'Inspeksi tersimpan. Semua kriteria dinyatakan sesuai.');
    }

    public function update(Request $request, string $inspection): RedirectResponse
    {
        $validated = $request->validate([
            'occurred_at' => ['required', 'date'],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $inspectedBy = $request->session()->get('supabase_user.id');

        DB::transaction(function () use ($validated, $inspection, $inspectedBy): void {
            $record = DB::table('student_inspections')
                ->where('id', $inspection)
                ->where('inspected_by', $inspectedBy)
                ->where('status', 'menunggu')
                ->lockForUpdate()
                ->first(['id']);

            if (! $record) {
                throw ValidationException::withMessages([
                    'inspection' => 'Inspeksi tidak ditemukan, bukan milik akun ini, atau sudah ditinjau.',
                ]);
            }

            DB::table('student_inspections')->where('id', $record->id)->update([
                'occurred_at' => $validated['occurred_at'],
                'location' => $validated['location'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'updated_at' => now(),
            ]);

            DB::table('violation_reports')
                ->where('inspection_id', $record->id)
                ->where('status', 'menunggu')
                ->update([
                    'occurred_at' => $validated['occurred_at'],
                    'description' => $validated['notes'] ?? null,
                    'updated_at' => now(),
                ]);
        });

        return redirect()->route('osis.dashboard', ['page' => 'periksa-kerapihan'])
            ->with('status', 'Waktu, lokasi, dan catatan inspeksi berhasil diperbarui.');
    }

    public function evidence(string $evidence): StreamedResponse
    {
        $record = DB::table('student_inspection_evidence')
            ->join('student_inspections', 'student_inspections.id', '=', 'student_inspection_evidence.inspection_id')
            ->where('student_inspection_evidence.id', $evidence)
            ->first([
                'student_inspection_evidence.storage_path',
                'student_inspection_evidence.original_name',
                'student_inspection_evidence.mime_type',
                'student_inspections.inspected_by',
            ]);

        abort_unless($record, 404);
        abort_if(
            session('supabase_user.role') === 'osis'
                && $record->inspected_by !== session('supabase_user.id'),
            403
        );
        abort_unless(Storage::disk('local')->exists($record->storage_path), 404);

        return Storage::disk('local')->response(
            $record->storage_path,
            $record->original_name,
            ['Content-Type' => $record->mime_type]
        );
    }
}

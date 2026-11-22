<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ViolationReportController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')->where('status', 'aktif')],
            'category_id' => ['required', 'integer', Rule::exists('violation_categories', 'id')->where('is_active', true)],
            'occurred_at' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::table('violation_reports')->insert([
            'student_id' => $validated['student_id'],
            'category_id' => $validated['category_id'],
            'reported_by' => $request->session()->get('supabase_user.id'),
            'occurred_at' => $validated['occurred_at'] ?? now(),
            'description' => $validated['description'] ?? null,
            'status' => 'menunggu',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('status', 'Laporan pelanggaran berhasil dicatat dan menunggu verifikasi.');
    }

    public function verify(Request $request, string $report): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['terverifikasi', 'ditolak'])],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($validated, $request, $report): void {
            $reportRecord = DB::table('violation_reports')
                ->where('id', $report)
                ->where('status', 'menunggu')
                ->lockForUpdate()
                ->first(['id', 'inspection_id']);

            if (! $reportRecord) {
                throw ValidationException::withMessages([
                    'report' => 'Laporan tidak ditemukan atau sudah diverifikasi sebelumnya.',
                ]);
            }

            DB::table('violation_reports')->where('id', $report)->update([
                'status' => $validated['status'],
                'verified_by' => $request->session()->get('supabase_user.id'),
                'verified_at' => now(),
                'updated_at' => now(),
            ]);

            if ($reportRecord->inspection_id) {
                DB::table('student_inspections')->where('id', $reportRecord->inspection_id)->update([
                    'status' => $validated['status'],
                    'updated_at' => now(),
                ]);
            }

            DB::table('disciplinary_actions')->insert([
                'report_id' => $report,
                'action_type' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
                'action_by' => $request->session()->get('supabase_user.id'),
                'action_at' => now(),
                'created_at' => now(),
            ]);
        });

        return back()->with('status', 'Status laporan berhasil diperbarui.');
    }

    public function export(): StreamedResponse
    {
        $reports = DB::table('violation_reports')
            ->join('students', 'students.id', '=', 'violation_reports.student_id')
            ->leftJoin('classes', 'classes.id', '=', 'students.class_id')
            ->join('violation_categories', 'violation_categories.id', '=', 'violation_reports.category_id')
            ->leftJoin('profiles as reporters', 'reporters.id', '=', 'violation_reports.reported_by')
            ->orderByDesc('violation_reports.occurred_at')
            ->get([
                'violation_reports.occurred_at',
                'students.nis',
                'students.full_name as student_name',
                'classes.name as class_name',
                'violation_categories.name as category_name',
                DB::raw('COALESCE(violation_reports.points_awarded, violation_categories.points) as points'),
                'reporters.full_name as reporter_name',
                'violation_reports.status',
            ]);

        return response()->streamDownload(function () use ($reports): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['waktu', 'nis', 'nama_siswa', 'kelas', 'kategori', 'poin', 'pelapor', 'status']);

            foreach ($reports as $report) {
                fputcsv($output, (array) $report);
            }

            fclose($output);
        }, 'laporan-pelanggaran.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}

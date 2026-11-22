<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoDataSeeder extends Seeder
{
    private const ACADEMIC_YEAR = '2026/2027';

    public function run(): void
    {
        DB::transaction(function (): void {
            $teacherId = DB::table('profiles')
                ->where('role', 'guru')
                ->where('is_active', true)
                ->value('id');
            $osisId = DB::table('profiles')
                ->where('role', 'osis')
                ->where('is_active', true)
                ->value('id');

            $classes = [];
            foreach ([10 => 'DEMO X-1', 11 => 'DEMO XI-1', 12 => 'DEMO XII-1'] as $grade => $name) {
                $classes[$grade] = $this->firstOrInsert('classes', [
                    'name' => $name,
                    'academic_year' => self::ACADEMIC_YEAR,
                ], [
                    'name' => $name,
                    'grade' => $grade,
                    'academic_year' => self::ACADEMIC_YEAR,
                    'homeroom_teacher_id' => $teacherId,
                    'is_active' => true,
                ]);
            }

            $categories = [];
            foreach ([
                ['name' => 'DEMO - Seragam', 'description' => 'Kategori contoh untuk uji CRUD.', 'points' => 10],
                ['name' => 'DEMO - Atribut', 'description' => 'Kategori contoh untuk uji CRUD.', 'points' => 5],
                ['name' => 'DEMO - Keterlambatan', 'description' => 'Kategori contoh untuk uji CRUD.', 'points' => 5],
                ['name' => 'DEMO - Barang Terlarang', 'description' => 'Kategori contoh untuk uji CRUD.', 'points' => 15],
            ] as $category) {
                $categories[$category['name']] = $this->firstOrInsert('violation_categories', [
                    'name' => $category['name'],
                ], [
                    ...$category,
                    'is_active' => true,
                ]);
            }

            $students = [];
            foreach ([
                ['nis' => 'DEMO261001', 'nisn' => 'DEMO-NISN-261001', 'full_name' => 'Siswa Demo 01', 'gender' => 'L', 'grade' => 10],
                ['nis' => 'DEMO261002', 'nisn' => 'DEMO-NISN-261002', 'full_name' => 'Siswa Demo 02', 'gender' => 'P', 'grade' => 10],
                ['nis' => 'DEMO261101', 'nisn' => 'DEMO-NISN-261101', 'full_name' => 'Siswa Demo 03', 'gender' => 'L', 'grade' => 11],
                ['nis' => 'DEMO261102', 'nisn' => 'DEMO-NISN-261102', 'full_name' => 'Siswa Demo 04', 'gender' => 'P', 'grade' => 11],
                ['nis' => 'DEMO261201', 'nisn' => 'DEMO-NISN-261201', 'full_name' => 'Siswa Demo 05', 'gender' => 'L', 'grade' => 12],
                ['nis' => 'DEMO261202', 'nisn' => 'DEMO-NISN-261202', 'full_name' => 'Siswa Demo 06', 'gender' => 'P', 'grade' => 12],
            ] as $student) {
                $nis = $student['nis'];
                $grade = $student['grade'];
                unset($student['grade']);

                $students[$nis] = $this->firstOrInsert('students', ['nis' => $nis], [
                    ...$student,
                    'class_id' => $classes[$grade],
                    'status' => 'aktif',
                ]);
            }

            $reports = [];
            foreach ([
                ['student' => 'DEMO261001', 'category' => 'DEMO - Seragam', 'description' => 'DEMO SIPELTA - Laporan menunggu 01'],
                ['student' => 'DEMO261102', 'category' => 'DEMO - Keterlambatan', 'description' => 'DEMO SIPELTA - Laporan menunggu 02'],
                ['student' => 'DEMO261201', 'category' => 'DEMO - Barang Terlarang', 'description' => 'DEMO SIPELTA - Laporan menunggu 03'],
            ] as $index => $report) {
                $reports[] = $this->firstOrInsert('violation_reports', [
                    'description' => $report['description'],
                ], [
                    'student_id' => $students[$report['student']],
                    'category_id' => $categories[$report['category']],
                    'reported_by' => $teacherId,
                    'occurred_at' => now()->subDays($index),
                    'description' => $report['description'],
                    'status' => 'menunggu',
                    'verified_by' => null,
                    'verified_at' => null,
                    'points_awarded' => null,
                ]);
            }

            foreach ([
                ['student' => 'DEMO261002', 'item' => 'Barang demo - Jam tangan'],
                ['student' => 'DEMO261102', 'item' => 'Barang demo - Earphone'],
            ] as $item) {
                $description = 'DEMO SIPELTA - Barang sitaan untuk uji CRUD';
                $this->firstOrInsert('confiscated_items', [
                    'student_id' => $students[$item['student']],
                    'item_name' => $item['item'],
                    'description' => $description,
                ], [
                    'student_id' => $students[$item['student']],
                    'report_id' => null,
                    'item_name' => $item['item'],
                    'description' => $description,
                    'confiscated_by' => $teacherId,
                    'confiscated_at' => now(),
                    'status' => 'disita',
                    'returned_at' => null,
                    'returned_to' => null,
                ]);
            }

            $inspectionCount = 0;
            if ($osisId) {
                $notes = 'DEMO SIPELTA - Inspeksi untuk uji coba OSIS';
                $pointsPerFinding = (int) DB::table('violation_categories')
                    ->where('id', $categories['DEMO - Seragam'])
                    ->value('points');
                $inspectionId = $this->firstOrInsert('student_inspections', [
                    'inspected_by' => $osisId,
                    'notes' => $notes,
                ], [
                    'student_id' => $students['DEMO261001'],
                    'inspected_by' => $osisId,
                    'occurred_at' => now()->subHour(),
                    'location' => 'Area kelas demo',
                    'notes' => $notes,
                    'status' => 'menunggu',
                ]);

                if (! DB::table('student_inspection_findings')->where('inspection_id', $inspectionId)->exists()) {
                    $checklist = [
                        'uniform' => ['Seragam (baju & celana/rok)', false, 'Seragam belum sesuai.'],
                        'attributes' => ['Atribut sekolah (dasi, topi, badge, lokasi)', true, null],
                        'belt' => ['Ikat pinggang', true, null],
                        'shoes' => ['Sepatu & kaos kaki', false, 'Kaos kaki belum sesuai.'],
                        'hair' => ['Rambut', true, null],
                        'nails' => ['Kuku', true, null],
                        'accessories' => ['Aksesori', true, null],
                    ];

                    foreach ($checklist as $key => [$label, $compliant, $details]) {
                        DB::table('student_inspection_findings')->insert([
                            'inspection_id' => $inspectionId,
                            'criterion_key' => $key,
                            'criterion_label' => $label,
                            'is_compliant' => $compliant,
                            'details' => $details,
                            'points' => $compliant ? 0 : $pointsPerFinding,
                            'created_at' => now(),
                        ]);
                    }
                }

                $inspectionReportDescription = 'DEMO SIPELTA - Laporan hasil inspeksi OSIS';
                $this->firstOrInsert('violation_reports', [
                    'description' => $inspectionReportDescription,
                ], [
                    'student_id' => $students['DEMO261001'],
                    'category_id' => $categories['DEMO - Seragam'],
                    'reported_by' => $osisId,
                    'inspection_id' => $inspectionId,
                    'occurred_at' => now()->subHour(),
                    'description' => $inspectionReportDescription,
                    'status' => 'menunggu',
                    'verified_by' => null,
                    'verified_at' => null,
                    'points_awarded' => $pointsPerFinding * 2,
                ]);
                $inspectionCount = 1;
            }

            if ($this->command) {
                $message = sprintf(
                    'Data demo siap: %d kelas, %d siswa, %d kategori, %d laporan, %d barang sitaan%s.',
                    count($classes),
                    count($students),
                    count($categories),
                    count($reports) + $inspectionCount,
                    2,
                    $inspectionCount ? ', dan 1 inspeksi OSIS' : ''
                );
                if (! $osisId) {
                    $message .= ' Inspeksi OSIS tidak dibuat karena belum ada profil OSIS aktif.';
                }

                $this->command->info($message);
            }
        });
    }

    private function firstOrInsert(string $table, array $identity, array $values): int
    {
        $id = DB::table($table)->where($identity)->value('id');

        if ($id !== null) {
            return (int) $id;
        }

        return (int) DB::table($table)->insertGetId([
            ...$values,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}

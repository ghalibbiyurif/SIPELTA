<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PageController extends Controller
{
    public function login()
    {
        $role = session('supabase_user.role');

        if ($role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        if ($role === 'guru') {
            return redirect()->route('guru.dashboard');
        }

        if ($role === 'osis') {
            return redirect()->route('osis.dashboard');
        }

        return view('auth.login');
    }

    public function adminDashboard()
    {
        if (! Schema::hasTable('violation_reports')) {
            return view('dashboard.admin', [
                'user' => session('supabase_user'),
                'totalReports' => 128,
                'lateToday' => 9,
                'confiscatedCount' => 14,
                'pendingCount' => 6,
                'months' => collect([
                    (object) ['label' => 'Nov', 'count' => 12],
                    (object) ['label' => 'Des', 'count' => 18],
                    (object) ['label' => 'Jan', 'count' => 15],
                    (object) ['label' => 'Feb', 'count' => 22],
                    (object) ['label' => 'Mar', 'count' => 28],
                ]),
                'maxMonthlyCount' => 28,
                'topClasses' => collect(),
                'topStudents' => collect(),
                'latestReports' => collect(),
                'activities' => collect(),
            ]);
        }

        $today = now()->toDateString();
        $lateCategoryIds = DB::table('violation_categories')
            ->whereRaw('LOWER(name) LIKE ?', ['%terlambat%'])
            ->select('id');

        $monthlyReports = DB::table('violation_reports')
            ->where('occurred_at', '>=', now()->startOfMonth()->subMonths(5))
            ->get(['occurred_at']);

        $months = collect(range(5, 0))->map(function (int $offset) use ($monthlyReports): object {
            $month = now()->startOfMonth()->subMonths($offset);

            return (object) [
                'label' => $month->translatedFormat('M'),
                'count' => $monthlyReports->filter(
                    fn ($report) => Carbon::parse($report->occurred_at)->format('Y-m') === $month->format('Y-m')
                )->count(),
            ];
        });

        $topClasses = DB::table('violation_reports')
            ->join('students', 'students.id', '=', 'violation_reports.student_id')
            ->join('classes', 'classes.id', '=', 'students.class_id')
            ->select('classes.name')
            ->selectRaw('COUNT(violation_reports.id) as case_count')
            ->groupBy('classes.id', 'classes.name')
            ->orderByDesc('case_count')
            ->limit(5)
            ->get();

        $topStudents = DB::table('violation_reports')
            ->join('students', 'students.id', '=', 'violation_reports.student_id')
            ->leftJoin('classes', 'classes.id', '=', 'students.class_id')
            ->join('violation_categories', 'violation_categories.id', '=', 'violation_reports.category_id')
            ->where('violation_reports.status', 'terverifikasi')
            ->select('students.id', 'students.full_name', 'classes.name as class_name')
            ->selectRaw('SUM(COALESCE(violation_reports.points_awarded, violation_categories.points)) as total_points')
            ->groupBy('students.id', 'students.full_name', 'classes.name')
            ->orderByDesc('total_points')
            ->limit(5)
            ->get();

        $latestReports = $this->latestReports(8);
        $maxMonthlyCount = max(1, (int) $months->max('count'));

        return view('dashboard.admin', [
            'user' => session('supabase_user'),
            'totalReports' => DB::table('violation_reports')->count(),
            'lateToday' => DB::table('violation_reports')->whereIn('category_id', $lateCategoryIds)->whereDate('occurred_at', $today)->count(),
            'confiscatedCount' => DB::table('confiscated_items')->where('status', 'disita')->count(),
            'pendingCount' => DB::table('violation_reports')->where('status', 'menunggu')->count(),
            'months' => $months,
            'maxMonthlyCount' => $maxMonthlyCount,
            'topClasses' => $topClasses,
            'topStudents' => $topStudents,
            'latestReports' => $latestReports,
            'activities' => $this->recentActions(),
        ]);
    }

    public function adminViolationTrends()
    {
        return view('dashboard.tren-pelanggaran');
    }

    public function guruDashboard()
    {
        if (! Schema::hasTable('violation_reports')) {
            return view('dashboard.guru.dashboard', [
                'user' => session('supabase_user'),
                'lateToday' => 0,
                'itemsToday' => 0,
                'pendingReports' => 0,
                'itemsHeld' => 0,
                'reports' => collect(),
                'inspectionFindings' => collect(),
                'inspectionEvidence' => collect(),
                'students' => collect(),
                'categories' => collect(),
                'recentReports' => collect(),
                'heldItems' => collect(),
                'activities' => collect(),
            ]);
        }

        $today = now()->toDateString();
        $lateCategoryIds = DB::table('violation_categories')
            ->whereRaw('LOWER(name) LIKE ?', ['%terlambat%'])
            ->select('id');

        $reports = $this->latestReports(12, 'menunggu');
        $inspectionIds = $reports->pluck('inspection_id')->filter()->all();
        $inspectionFindings = $inspectionIds === []
            ? collect()
            : DB::table('student_inspection_findings')->whereIn('inspection_id', $inspectionIds)->get()->groupBy('inspection_id');
        $inspectionEvidence = $inspectionIds === []
            ? collect()
            : DB::table('student_inspection_evidence')->whereIn('inspection_id', $inspectionIds)->get()->groupBy('inspection_id');

        return view('dashboard.guru.dashboard', [
            'user' => session('supabase_user'),
            'lateToday' => DB::table('violation_reports')->whereIn('category_id', $lateCategoryIds)->whereDate('occurred_at', $today)->count(),
            'itemsToday' => DB::table('confiscated_items')->whereDate('confiscated_at', $today)->count(),
            'pendingReports' => DB::table('violation_reports')->where('status', 'menunggu')->count(),
            'itemsHeld' => DB::table('confiscated_items')->where('status', 'disita')->count(),
            'reports' => $reports,
            'inspectionFindings' => $inspectionFindings,
            'inspectionEvidence' => $inspectionEvidence,
            'activities' => $this->recentActions(),
            'students' => DB::table('students')->where('status', 'aktif')->orderBy('full_name')->get(['id', 'full_name', 'nis']),
            'categories' => DB::table('violation_categories')->where('is_active', true)->orderBy('name')->get(['id', 'name', 'points']),
            'recentReports' => $this->latestReports(10),
            'heldItems' => DB::table('confiscated_items')
                ->join('students', 'students.id', '=', 'confiscated_items.student_id')
                ->where('confiscated_items.status', 'disita')
                ->orderByDesc('confiscated_items.confiscated_at')
                ->limit(10)
                ->get([
                    'confiscated_items.id',
                    'confiscated_items.item_name',
                    'confiscated_items.confiscated_at',
                    'students.full_name as student_name',
                ]),
        ]);
    }

    public function guruPage(string $page)
    {
        $pages = [
            'dashboard' => 'dashboard',
            'catat-keterlambatan' => 'catat-keterlambatan',
            'periksa-barang' => 'periksa-barang',
            'verifikasi-laporan' => 'verifikasi-laporan',
            'riwayat-pelanggaran' => 'riwayat-pelanggaran',
        ];

        abort_unless(isset($pages[$page]), 404);

        if ($page === 'dashboard') {
            return $this->guruDashboard();
        }

        $students = Schema::hasTable('students')
            ? DB::table('students')->where('status', 'aktif')->orderBy('full_name')->get(['id', 'full_name', 'nis'])
            : collect();

        $categories = Schema::hasTable('violation_categories')
            ? DB::table('violation_categories')->where('is_active', true)->orderBy('name')->get(['id', 'name', 'points'])
            : collect();

        $reports = Schema::hasTable('violation_reports')
            ? $this->latestReports(100)
            : collect();
        $reportStatusCounts = Schema::hasTable('violation_reports')
            ? DB::table('violation_reports')->select('status')->selectRaw('COUNT(*) as count')->groupBy('status')->pluck('count', 'status')->all()
            : [];
        $inspectionIds = $reports->pluck('inspection_id')->filter()->all();
        $inspectionFindings = $inspectionIds === [] || ! Schema::hasTable('student_inspection_findings')
            ? collect()
            : DB::table('student_inspection_findings')->whereIn('inspection_id', $inspectionIds)->get()->groupBy('inspection_id');
        $inspectionEvidence = $inspectionIds === [] || ! Schema::hasTable('student_inspection_evidence')
            ? collect()
            : DB::table('student_inspection_evidence')->whereIn('inspection_id', $inspectionIds)->get()->groupBy('inspection_id');
        $lateCategories = $categories->filter(fn ($category) => str_contains(strtolower($category->name), 'terlambat'));
        $lateCategoryIds = $lateCategories->pluck('id');
        $recentLateReports = Schema::hasTable('violation_reports') && $lateCategoryIds->isNotEmpty()
            ? DB::table('violation_reports')
                ->join('students', 'students.id', '=', 'violation_reports.student_id')
                ->leftJoin('classes', 'classes.id', '=', 'students.class_id')
                ->leftJoin('profiles as reporters', 'reporters.id', '=', 'violation_reports.reported_by')
                ->whereIn('violation_reports.category_id', $lateCategoryIds)
                ->orderByDesc('violation_reports.occurred_at')
                ->limit(20)
                ->get([
                    'violation_reports.occurred_at',
                    'violation_reports.description',
                    'violation_reports.status',
                    'students.full_name as student_name',
                    'students.nis',
                    'classes.name as class_name',
                    'reporters.full_name as reporter_name',
                ])
            : collect();
        $confiscatedItems = Schema::hasTable('confiscated_items') && Schema::hasTable('students')
            ? DB::table('confiscated_items')
                ->join('students', 'students.id', '=', 'confiscated_items.student_id')
                ->leftJoin('classes', 'classes.id', '=', 'students.class_id')
                ->leftJoin('profiles as confiscators', 'confiscators.id', '=', 'confiscated_items.confiscated_by')
                ->orderByDesc('confiscated_items.confiscated_at')
                ->limit(100)
                ->get([
                    'confiscated_items.id',
                    'confiscated_items.item_name',
                    'confiscated_items.description',
                    'confiscated_items.confiscated_at',
                    'confiscated_items.status',
                    'confiscated_items.returned_to',
                    'students.full_name as student_name',
                    'students.nis',
                    'classes.name as class_name',
                    'confiscators.full_name as confiscator_name',
                ])
            : collect();
        $verifiedPoints = Schema::hasTable('violation_reports') && Schema::hasTable('violation_categories')
            ? DB::table('violation_reports')
                ->join('violation_categories', 'violation_categories.id', '=', 'violation_reports.category_id')
                ->where('violation_reports.status', 'terverifikasi')
                ->selectRaw('COALESCE(SUM(COALESCE(violation_reports.points_awarded, violation_categories.points)), 0) as total')
                ->value('total')
            : 0;
        $topViolationCategory = Schema::hasTable('violation_reports') && Schema::hasTable('violation_categories')
            ? DB::table('violation_reports')
                ->join('violation_categories', 'violation_categories.id', '=', 'violation_reports.category_id')
                ->select('violation_categories.name')
                ->selectRaw('COUNT(*) as report_count')
                ->groupBy('violation_categories.name')
                ->orderByDesc('report_count')
                ->first()
            : null;

        return view('dashboard.guru.'.$pages[$page], [
            'user' => session('supabase_user'),
            'students' => $students,
            'categories' => $categories,
            'lateCategories' => $lateCategories,
            'recentLateReports' => $recentLateReports,
            'reports' => $reports,
            'reportStatusCounts' => $reportStatusCounts,
            'inspectionFindings' => $inspectionFindings,
            'inspectionEvidence' => $inspectionEvidence,
            'pendingReports' => Schema::hasTable('violation_reports') ? DB::table('violation_reports')->where('status', 'menunggu')->count() : 0,
            'confiscatedItems' => $confiscatedItems,
            'itemsToday' => Schema::hasTable('confiscated_items') ? DB::table('confiscated_items')->whereDate('confiscated_at', now()->toDateString())->count() : 0,
            'itemsHeld' => Schema::hasTable('confiscated_items') ? DB::table('confiscated_items')->where('status', 'disita')->count() : 0,
            'totalReports' => Schema::hasTable('violation_reports') ? DB::table('violation_reports')->count() : 0,
            'verifiedPoints' => $verifiedPoints,
            'topViolationCategory' => $topViolationCategory,
        ]);
    }

    public function osisDashboard()
    {
        $userId = session('supabase_user.id');
        $month = now()->startOfMonth();

        $checklist = [
            'uniform' => 'Seragam (baju & celana/rok)',
            'attributes' => 'Atribut sekolah (dasi, topi, badge, lokasi)',
            'belt' => 'Ikat pinggang',
            'shoes' => 'Sepatu & kaos kaki',
            'hair' => 'Rambut',
            'nails' => 'Kuku',
            'accessories' => 'Aksesori',
        ];

        if (! Schema::hasTable('student_inspections')) {
            return view('dashboard.osis', [
                'user' => session('supabase_user'),
                'monthlyCount' => 0,
                'pendingCount' => 0,
                'verifiedCount' => 0,
                'rejectedCount' => 0,
                'students' => collect(),
                'categories' => collect(),
                'checklist' => $checklist,
                'inspections' => collect(),
                'findings' => collect(),
                'evidence' => collect(),
            ]);
        }

        $inspections = DB::table('student_inspections')
            ->join('students', 'students.id', '=', 'student_inspections.student_id')
            ->leftJoin('classes', 'classes.id', '=', 'students.class_id')
            ->leftJoin('violation_reports', 'violation_reports.inspection_id', '=', 'student_inspections.id')
            ->where('student_inspections.inspected_by', $userId)
            ->orderByDesc('student_inspections.occurred_at')
            ->limit(20)
            ->get([
                'student_inspections.id',
                'student_inspections.occurred_at',
                'student_inspections.location',
                'student_inspections.notes',
                'student_inspections.status',
                'students.full_name as student_name',
                'students.nis',
                'classes.name as class_name',
                'violation_reports.id as report_id',
                'violation_reports.status as report_status',
                'violation_reports.points_awarded',
            ]);

        $inspectionIds = $inspections->pluck('id')->all();
        $findings = $inspectionIds === []
            ? collect()
            : DB::table('student_inspection_findings')->whereIn('inspection_id', $inspectionIds)->get()->groupBy('inspection_id');
        $evidence = $inspectionIds === []
            ? collect()
            : DB::table('student_inspection_evidence')->whereIn('inspection_id', $inspectionIds)->get()->groupBy('inspection_id');

        return view('dashboard.osis', [
            'user' => session('supabase_user'),
            'students' => DB::table('students')->where('status', 'aktif')->orderBy('full_name')->get(['id', 'nis', 'full_name']),
            'categories' => DB::table('violation_categories')->where('is_active', true)->orderBy('name')->get(['id', 'name', 'points']),
            'inspections' => $inspections,
            'findings' => $findings,
            'evidence' => $evidence,
            'todayCount' => DB::table('student_inspections')->where('inspected_by', $userId)->whereDate('occurred_at', now()->toDateString())->count(),
            'todayFindings' => DB::table('student_inspection_findings')
                ->join('student_inspections', 'student_inspections.id', '=', 'student_inspection_findings.inspection_id')
                ->where('student_inspections.inspected_by', $userId)
                ->whereDate('student_inspections.occurred_at', now()->toDateString())
                ->where('student_inspection_findings.is_compliant', false)
                ->count(),
            'monthlyCount' => DB::table('student_inspections')->where('inspected_by', $userId)->where('occurred_at', '>=', $month)->count(),
            'pendingCount' => DB::table('student_inspections')->where('inspected_by', $userId)->where('status', 'menunggu')->count(),
            'verifiedCount' => DB::table('student_inspections')->where('inspected_by', $userId)->where('status', 'terverifikasi')->count(),
            'rejectedCount' => DB::table('student_inspections')->where('inspected_by', $userId)->where('status', 'ditolak')->count(),
            'checklist' => $checklist,
        ]);
    }

    public function dataMaster(Request $request)
    {
        $tab = $request->string('tab')->toString();
        $tab = in_array($tab, ['users', 'students', 'classes', 'categories'], true) ? $tab : 'students';

        if (! Schema::hasTable('students')) {
            return view('dashboard.data-master', [
                'students' => new LengthAwarePaginator([], 0, 15),
                'tab' => $tab,
                'classes' => collect(),
                'classRecords' => collect(),
                'users' => collect(),
                'categories' => collect(),
                'totalUsers' => 0,
                'classCount' => 0,
                'studentCount' => 0,
                'categoryCount' => 0,
                'activeStudentCount' => 0,
                'inactiveStudentCount' => 0,
                'totalReports' => 0,
                'pendingReports' => 0,
                'studentsWithReports' => 0,
            ]);
        }

        $pointSubquery = DB::table('violation_reports')
            ->join('violation_categories', 'violation_categories.id', '=', 'violation_reports.category_id')
            ->where('violation_reports.status', 'terverifikasi')
            ->select('violation_reports.student_id')
            ->selectRaw('SUM(COALESCE(violation_reports.points_awarded, violation_categories.points)) as total_points')
            ->groupBy('violation_reports.student_id');

        $students = DB::table('students')
            ->leftJoin('classes', 'classes.id', '=', 'students.class_id')
            ->leftJoinSub($pointSubquery, 'points', fn ($join) => $join->on('students.id', '=', 'points.student_id'))
            ->select([
                'students.id',
                'students.nis',
                'students.nisn',
                'students.full_name',
                'students.gender',
                'students.class_id',
                'students.status',
                'classes.name as class_name',
                'points.total_points',
            ])
            ->when($request->filled('q'), function ($query) use ($request): void {
                $search = '%'.$request->string('q')->toString().'%';
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->whereRaw('LOWER(students.full_name) LIKE LOWER(?)', [$search])
                        ->orWhereRaw('LOWER(students.nis) LIKE LOWER(?)', [$search])
                        ->orWhereRaw('LOWER(students.nisn) LIKE LOWER(?)', [$search])
                        ->orWhereRaw('LOWER(classes.name) LIKE LOWER(?)', [$search]);
                });
            })
            ->when($request->filled('class_id'), fn ($query) => $query->where('students.class_id', $request->integer('class_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('students.status', $request->string('status')->toString()))
            ->orderBy('students.full_name')
            ->paginate(15)
            ->withQueryString();

        return view('dashboard.data-master', [
            'students' => $students,
            'tab' => $tab,
            'classes' => DB::table('classes')->orderBy('grade')->orderBy('name')->get(['id', 'name']),
            'classRecords' => DB::table('classes')
                ->leftJoin('profiles', 'profiles.id', '=', 'classes.homeroom_teacher_id')
                ->orderBy('classes.grade')
                ->orderBy('classes.name')
                ->get([
                    'classes.id',
                    'classes.name',
                    'classes.grade',
                    'classes.academic_year',
                    'classes.is_active',
                    'profiles.full_name as teacher_name',
                ]),
            'users' => DB::table('profiles')->orderBy('full_name')->get(['id', 'email', 'full_name', 'role', 'is_active']),
            'categories' => DB::table('violation_categories')->orderBy('name')->get(['id', 'name', 'description', 'points', 'is_active']),
            'totalUsers' => DB::table('profiles')->count(),
            'classCount' => DB::table('classes')->where('is_active', true)->count(),
            'studentCount' => DB::table('students')->count(),
            'categoryCount' => DB::table('violation_categories')->where('is_active', true)->count(),
            'activeStudentCount' => DB::table('students')->where('status', 'aktif')->count(),
            'inactiveStudentCount' => DB::table('students')->whereIn('status', ['nonaktif', 'lulus'])->count(),
            'totalReports' => DB::table('violation_reports')->count(),
            'pendingReports' => DB::table('violation_reports')->where('status', 'menunggu')->count(),
            'studentsWithReports' => DB::table('violation_reports')->distinct()->count('student_id'),
        ]);
    }

    private function latestReports(int $limit, ?string $status = null)
    {
        return DB::table('violation_reports')
            ->join('students', 'students.id', '=', 'violation_reports.student_id')
            ->leftJoin('classes', 'classes.id', '=', 'students.class_id')
            ->join('violation_categories', 'violation_categories.id', '=', 'violation_reports.category_id')
            ->leftJoin('profiles as reporters', 'reporters.id', '=', 'violation_reports.reported_by')
            ->when($status, fn ($query) => $query->where('violation_reports.status', $status))
            ->orderByDesc('violation_reports.occurred_at')
            ->limit($limit)
            ->get([
                'violation_reports.id',
                'violation_reports.category_id',
                'violation_reports.inspection_id',
                'violation_reports.occurred_at',
                'violation_reports.description',
                'violation_reports.status',
                'students.full_name as student_name',
                'students.nis',
                'classes.name as class_name',
                'violation_categories.name as category_name',
                DB::raw('COALESCE(violation_reports.points_awarded, violation_categories.points) as points'),
                'reporters.full_name as reporter_name',
            ]);
    }

    private function recentActions()
    {
        return DB::table('disciplinary_actions')
            ->join('violation_reports', 'violation_reports.id', '=', 'disciplinary_actions.report_id')
            ->join('students', 'students.id', '=', 'violation_reports.student_id')
            ->leftJoin('profiles as actors', 'actors.id', '=', 'disciplinary_actions.action_by')
            ->orderByDesc('disciplinary_actions.action_at')
            ->limit(8)
            ->get([
                'disciplinary_actions.action_type',
                'disciplinary_actions.notes',
                'disciplinary_actions.action_at',
                'students.full_name as student_name',
                'actors.full_name as actor_name',
            ]);
    }
}

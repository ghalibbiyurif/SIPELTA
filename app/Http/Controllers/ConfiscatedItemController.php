<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ConfiscatedItemController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')->where('status', 'aktif')],
            'report_id' => [
                'nullable',
                'integer',
                Rule::exists('violation_reports', 'id')->where('student_id', $request->input('student_id')),
            ],
            'item_name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'confiscated_at' => ['nullable', 'date'],
        ]);

        DB::table('confiscated_items')->insert([
            'student_id' => $validated['student_id'],
            'report_id' => $validated['report_id'] ?? null,
            'item_name' => $validated['item_name'],
            'description' => $validated['description'] ?? null,
            'confiscated_by' => $request->session()->get('supabase_user.id'),
            'confiscated_at' => $validated['confiscated_at'] ?? now(),
            'status' => 'disita',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('status', 'Barang sitaan berhasil dicatat.');
    }

    public function returnItem(Request $request, string $item): RedirectResponse
    {
        $validated = $request->validate([
            'returned_to' => ['required', 'string', 'max:255'],
        ]);

        $updated = DB::table('confiscated_items')
            ->where('id', $item)
            ->where('status', 'disita')
            ->update([
                'status' => 'dikembalikan',
                'returned_at' => now(),
                'returned_to' => $validated['returned_to'],
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            throw ValidationException::withMessages([
                'item' => 'Barang tidak ditemukan atau sudah tidak berstatus disita.',
            ]);
        }

        return back()->with('status', 'Pengembalian barang berhasil dicatat.');
    }
}

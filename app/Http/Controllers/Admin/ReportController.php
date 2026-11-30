<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    /**
     * Daftar laporan dari pengguna.
     */
    public function index(Request $request)
    {
        $status = $request->query('status');

        $laporan = Report::with('user')
            ->when(
                array_key_exists((string) $status, Report::STATUS),
                fn ($q) => $q->where('status', $status)
            )
            // Yang belum ditangani naik ke atas. CASE dipakai
            // karena berlaku di MySQL maupun SQLite.
            ->orderByRaw(
                "CASE status WHEN 'baru' THEN 0"
                . " WHEN 'diproses' THEN 1 ELSE 2 END"
            )
            ->latest()
            ->get();

        return view('admin.laporan.index', [
            'laporan' => $laporan,
            'status' => $status,
            'daftarStatus' => Report::STATUS,
            'jumlahPerStatus' => Report::selectRaw('status, COUNT(*) as jumlah')
                ->groupBy('status')
                ->pluck('jumlah', 'status'),
        ]);
    }

    /**
     * Mengubah status dan menulis tanggapan.
     */
    public function update(Request $request, Report $report)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Report::STATUS))],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ]);

        $report->update($data);

        return back()->with('success', 'Laporan diperbarui.');
    }

    /**
     * Menghapus laporan yang sudah tidak diperlukan.
     */
    public function destroy(Report $report)
    {
        $report->delete();

        return redirect()
            ->route('admin.laporan.index')
            ->with('success', 'Laporan dihapus.');
    }
}

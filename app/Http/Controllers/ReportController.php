<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    /**
     * Formulir lapor sekaligus daftar laporan sendiri.
     */
    public function index(Request $request)
    {
        return view('laporan', [
            'kategoriAwal' => $request->query('kategori', 'materi'),
            'halamanAwal' => $request->query('halaman'),
            'laporan' => Report::where('user_id', $request->user()->id)
                ->latest()
                ->get(),
            'kategori' => Report::KATEGORI,
        ]);
    }

    /**
     * Menyimpan laporan baru.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'kategori' => ['required', Rule::in(array_keys(Report::KATEGORI))],
            'halaman' => ['nullable', 'string', 'max:255'],
            'isi' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'isi.min' => 'Tolong jelaskan sedikit lebih rinci, '
                . 'minimal 10 huruf.',
        ]);

        $request->user()->reports()->create($data + ['status' => 'baru']);

        return redirect()
            ->route('laporan')
            ->with(
                'success',
                'Laporanmu sudah terkirim. Terima kasih sudah membantu '
                    . 'memperbaiki SHIRUBE.'
            );
    }
}

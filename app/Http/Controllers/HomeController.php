<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use App\Models\Exercise;
use App\Models\GrammarPoint;
use App\Models\Kanji;
use App\Models\Testimonial;
use App\Models\Vocabulary;

class HomeController extends Controller
{
    /**
     * Beranda dengan ringkasan isi materi yang tersedia.
     */
    public function index()
    {
        return view('welcome', [
            'testimoni' => Testimonial::published()
                ->with('user')
                ->latest()
                ->limit(3)
                ->get(),
            'statistik' => [
                ['angka' => Chapter::available()->count(), 'label' => 'Bab materi'],
                ['angka' => Vocabulary::count(), 'label' => 'Kosakata'],
                ['angka' => Kanji::count(), 'label' => 'Kanji'],
                ['angka' => GrammarPoint::count(), 'label' => 'Pola kalimat'],
                ['angka' => Exercise::count(), 'label' => 'Soal latihan'],
            ],
        ]);
    }
}

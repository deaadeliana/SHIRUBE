<?php

namespace App\Http\Controllers;

use App\Models\Testimonial;
use Illuminate\Http\Request;

class TestimonialController extends Controller
{
    /**
     * Menyimpan atau memperbarui testimoni. Formulirnya ada di
     * halaman profil, jadi ke sanalah kembalinya.
     */
    public function store(Request $request)
    {
        // Halaman profil memuat tiga formulir, jadi pesan
        // galatnya dipisah per kantong.
        $data = $request->validateWithBag('testimoni', [
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'isi' => ['required', 'string', 'min:15', 'max:500'],
        ], [
            'isi.min' => 'Tulis sedikit lebih panjang, minimal 15 huruf.',
        ]);

        // Testimoni yang diubah harus ditinjau ulang sebelum tayang
        Testimonial::updateOrCreate(
            ['user_id' => $request->user()->id],
            $data + ['is_published' => false]
        );

        return redirect()
            ->route('profil')
            ->withFragment('testimoni')
            ->with(
                'success',
                'Terima kasih! Testimonimu akan tayang setelah '
                    . 'ditinjau pengelola.'
            );
    }
}

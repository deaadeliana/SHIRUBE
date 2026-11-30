<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Testimonial;

class TestimonialController extends Controller
{
    /**
     * Daftar testimoni, yang menunggu tinjauan di atas.
     */
    public function index()
    {
        return view('admin.testimoni.index', [
            'testimoni' => Testimonial::with('user')
                ->orderBy('is_published')
                ->latest()
                ->get(),
            'jumlahMenunggu' => Testimonial::where('is_published', false)
                ->count(),
        ]);
    }

    /**
     * Menayangkan atau menyembunyikan satu testimoni.
     */
    public function toggle(Testimonial $testimonial)
    {
        $testimonial->update([
            'is_published' => ! $testimonial->is_published,
        ]);

        return back()->with(
            'success',
            $testimonial->is_published
                ? 'Testimoni sekarang tayang di beranda.'
                : 'Testimoni disembunyikan dari beranda.'
        );
    }

    /**
     * Menghapus testimoni.
     */
    public function destroy(Testimonial $testimonial)
    {
        $testimonial->delete();

        return redirect()
            ->route('admin.testimoni.index')
            ->with('success', 'Testimoni dihapus.');
    }
}

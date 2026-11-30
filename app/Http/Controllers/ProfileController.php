<?php

namespace App\Http\Controllers;

use App\Models\PracticeAttempt;
use App\Models\QuizAttempt;
use App\Models\Testimonial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    /**
     * Halaman profil beserta ringkasan belajarnya.
     */
    public function edit(Request $request)
    {
        $user = $request->user();

        $latihan = PracticeAttempt::where('user_id', $user->id);
        $kuis = QuizAttempt::where('user_id', $user->id);

        return view('profil', [
            'user' => $user,
            'testimoni' => $user->testimonial,

            // Testimoni pengguna lain yang sudah ditinjau
            'testimoniLain' => Testimonial::published()
                ->with('user')
                ->where('user_id', '!=', $user->id)
                ->latest()
                ->limit(6)
                ->get(),
            'jumlahBab' => (clone $latihan)->distinct('chapter_id')
                ->count('chapter_id'),
            'jumlahLatihan' => (clone $latihan)->count(),
            'jumlahKuis' => (clone $kuis)->count(),
            'nilaiTerbaik' => (int) max(
                (clone $latihan)->max('nilai') ?? 0,
                (clone $kuis)->max('nilai') ?? 0
            ),
        ]);
    }

    /**
     * Memperbarui nama dan email.
     */
    public function update(Request $request)
    {
        $user = $request->user();

        // Dua formulir berbeda dalam satu halaman, jadi
        // kesalahannya dipisah agar tampil di tempat yang benar.
        $data = $request->validateWithBag('updateProfil', [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ], [
            'email.unique' => 'Email ini sudah dipakai akun lain.',
        ]);

        $user->fill($data);

        // Mengganti email membatalkan status terverifikasi
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return redirect()
            ->route('profil')
            ->with('success', 'Profil berhasil diperbarui.');
    }

    /**
     * Mengganti kata sandi, dengan memastikan kata sandi
     * lama diketahui lebih dulu.
     */
    public function updatePassword(Request $request)
    {
        $data = $request->validateWithBag('gantiSandi', [
            'kata_sandi_lama' => ['required', 'string'],
            'password' => [
                'required',
                'confirmed',
                Password::min(8)->letters()->numbers(),
            ],
        ], [
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ]);

        if (! Hash::check($data['kata_sandi_lama'], $request->user()->password)) {
            return back()->withErrors(
                ['kata_sandi_lama' => 'Kata sandi lama tidak cocok.'],
                'gantiSandi'
            );
        }

        $request->user()->update([
            'password' => Hash::make($data['password']),
        ]);

        // Sesi lain dengan kata sandi lama ikut diputus
        Auth::logoutOtherDevices($data['password']);

        return redirect()
            ->route('profil')
            ->with('success', 'Kata sandi berhasil diganti.');
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as AturanSandi;

/**
 * Pemulihan kata sandi lewat tautan yang dikirim ke email.
 */
class PasswordResetController extends Controller
{
    /**
     * Formulir "lupa kata sandi".
     */
    public function showRequest()
    {
        return view('auth.lupa-sandi');
    }

    /**
     * Mengirim tautan pemulihan.
     */
    public function sendLink(Request $request)
    {
        $request->validate(
            ['email' => ['required', 'email', 'max:255']],
            ['email.required' => 'Email harus diisi.']
        );

        $status = Password::sendResetLink($request->only('email'));

        // Pesannya sengaja sama untuk email yang terdaftar maupun
        // tidak, supaya tidak bisa dipakai menebak akun yang ada.
        if ($status === Password::RESET_THROTTLED) {
            return back()->withErrors([
                'email' => 'Tautan baru saja dikirim. '
                    . 'Tunggu sebentar sebelum meminta lagi.',
            ]);
        }

        return back()->with(
            'status',
            'Kalau emailnya terdaftar, tautan pemulihan sudah kami '
                . 'kirim. Periksa kotak masuk dan folder spam.'
        );
    }

    /**
     * Formulir kata sandi baru.
     */
    public function showReset(Request $request, string $token)
    {
        return view('auth.atur-sandi', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    /**
     * Menyimpan kata sandi baru.
     */
    public function reset(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => [
                'required',
                'confirmed',
                AturanSandi::min(8)->letters()->numbers(),
            ],
        ], [
            'password.confirmed' => 'Ulangan kata sandinya belum sama.',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user) use ($request) {

                $user->forceFill([
                    'password' => Hash::make($request->password),

                    // Sesi lama ikut gugur bersama token ingat saya
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors([
                'email' => 'Tautannya sudah kedaluwarsa atau tidak '
                    . 'berlaku. Minta tautan baru.',
            ]);
        }

        return redirect()
            ->route('login')
            ->with(
                'status',
                'Kata sandimu sudah diganti. Silakan masuk.'
            );
    }
}

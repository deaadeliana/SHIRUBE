<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    /**
     * Formulir pendaftaran akun pembelajar.
     */
    public function showRegister()
    {
        if (Auth::check()) {
            return redirect()->route('progres');
        }

        return view('auth.register');
    }

    /**
     * Membuat akun baru lalu langsung memasukkannya.
     */
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:users,email',
            ],
            'password' => [
                'required',
                'confirmed',
                Password::min(8)->letters()->numbers(),
            ],
        ], [
            'email.unique' => 'Email ini sudah terdaftar.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        // is_admin sengaja tidak diisi di sini agar akun baru
        // selalu berupa akun pembelajar biasa.

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()
            ->route('progres')
            ->with('success', 'Selamat datang di SHIRUBE, ' . $user->name . '!');
    }

    /**
     * Satu formulir masuk untuk pembelajar maupun administrator.
     * Perannya dipilih sendiri lewat tombol di formulir.
     */
    public function showLogin(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route('progres');
        }

        return view('auth.login', [
            'peran' => $request->query('peran') === 'admin'
                ? 'admin'
                : 'pengguna',
        ]);
    }

    /**
     * Memproses percobaan masuk sesuai peran yang dipilih.
     */
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'peran' => ['nullable', Rule::in(['pengguna', 'admin'])],
        ]);

        $peran = $data['peran'] ?? 'pengguna';

        $kredensial = [
            'email' => $data['email'],
            'password' => $data['password'],
        ];

        // Pintu administrator hanya menerima akun yang memang
        // ditandai sebagai administrator.
        if ($peran === 'admin') {
            $kredensial['is_admin'] = 1;
        }

        if (! Auth::attempt($kredensial, $request->boolean('ingat'))) {
            return back()
                ->withErrors([
                    'email' => $peran === 'admin'
                        ? 'Email atau kata sandi salah, atau akun itu '
                            . 'bukan administrator.'
                        : 'Email atau kata sandi salah.',
                ])
                ->withInput([
                    'email' => $data['email'],
                    'peran' => $peran,
                ]);
        }

        $request->session()->regenerate();

        return $peran === 'admin'
            ? redirect()->intended(route('admin.dashboard'))
            : redirect()->intended(route('progres'));
    }

    /**
     * Keluar dari akun pembelajar.
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('beranda');
    }
}

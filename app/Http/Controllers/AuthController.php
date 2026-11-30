<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * Menampilkan halaman login Admin dan Anggota.
     */
    public function formMasuk()
    {
        return view('masuk');
    }

    /**
     * Proses login Admin dan Anggota.
     */
    public function masuk(Request $request)
    {
        $kredensial = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        if (Auth::guard('web')->attempt(
            $kredensial,
            $request->boolean('remember')
        )) {
            // Regenerasi session setelah login berhasil.
            $request->session()->regenerate();

            $user = Auth::guard('web')->user();

            // Login Admin.
            if ($user->role === 'admin') {
                return redirect()->route('dashboard');
            }

            // Login Anggota.
            if ($user->role === 'anggota') {
                if (!$user->anggota) {
                    Auth::guard('web')->logout();

                    $request->session()->invalidate();
                    $request->session()->regenerateToken();

                    return redirect()->route('login')
                        ->withErrors([
                            'email' => 'Akun Anggota belum terhubung dengan data anggota.'
                        ]);
                }

                return redirect()->route('anggota.dashboard');
            }

            // Jika role tidak dikenali.
            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors([
                    'email' => 'Role akun tidak dikenali.'
                ]);
        }

        // Jika email atau password salah.
        return back()
            ->withErrors([
                'email' => 'Email atau kata sandi salah.'
            ])
            ->onlyInput('email');
    }

    /**
     * Proses logout Admin dan Anggota.
     */
    public function keluar(Request $request)
    {
        // Logout dari guard web.
        Auth::guard('web')->logout();

        // Hapus seluruh data session.
        $request->session()->flush();

        // Buat token CSRF baru.
        $request->session()->regenerateToken();

        // Kembali ke halaman login.
        return redirect()->route('login')
            ->with('success', 'Berhasil keluar dari akun.');
    }
}

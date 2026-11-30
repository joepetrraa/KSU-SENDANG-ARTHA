<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Anggota;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AnggotaRegisterController extends Controller
{
    public function create()
    {
        return view('anggota.register');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'kode_anggota' => ['required', 'exists:anggota,kode_anggota'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'min:8', 'confirmed'],
        ]);

        $anggota = Anggota::where(
            'kode_anggota',
            $data['kode_anggota']
        )->firstOrFail();

        if ($anggota->user()->exists()) {
            return back()->withErrors([
                'kode_anggota' => 'Anggota ini sudah memiliki akun.'
            ]);
        }

        User::create([
            'name' => $anggota->nama,
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => 'anggota',
            'anggota_id' => $anggota->id,
        ]);

        return redirect()->route('login')
            ->with('success', 'Akun Anggota berhasil dibuat. Silakan login.');
    }
}

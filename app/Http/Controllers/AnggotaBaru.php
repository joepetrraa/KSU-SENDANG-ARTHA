<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TambahAnggotaController extends Controller
{
    /**
     * Menampilkan formulir tambah anggota untuk admin.
     */
    public function create(Request $request): View
    {
        $this->pastikanAdmin($request);

        return view('anggota-form');
    }

    /**
     * Memvalidasi dan menyimpan data anggota baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->pastikanAdmin($request);

        // Nama input harus sama dengan atribut name pada formulir Naila.
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:500'],
        ], [
            'nama.required' => 'Nama anggota wajib diisi.',
            'nama.max' => 'Nama anggota maksimal 100 karakter.',
            'no_hp.max' => 'Nomor HP maksimal 20 karakter.',
            'alamat.max' => 'Alamat maksimal 500 karakter.',
        ]);

        // Simpan kolom yang sudah divalidasi ke database.
        $anggota = new Anggota();
        $anggota->nama = $data['nama'];
        $anggota->no_hp = $data['no_hp'] ?? null;
        $anggota->alamat = $data['alamat'] ?? null;
        $anggota->save();

        // Kembali ke daftar anggota dengan pesan untuk ditampilkan di Blade.
        return redirect()
            ->route('anggota.index')
            ->with('success', 'Anggota baru berhasil ditambahkan.');
    }

    /**
     * Membatasi akses formulir dan penyimpanan kepada admin.
     */
    private function pastikanAdmin(Request $request): void
    {
        if ($request->user()?->role !== 'admin') {
            abort(403, 'Anda tidak memiliki akses untuk menambahkan anggota.');
        }
    }
}

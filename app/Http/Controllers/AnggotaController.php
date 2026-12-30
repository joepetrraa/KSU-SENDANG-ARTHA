<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnggotaController extends Controller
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

        $data = $request->validate([
            'kode_anggota' => ['required', 'string', 'max:255', 'unique:anggota,kode_anggota'],
            'nama' => ['required', 'string', 'max:100'],
            'pekerjaan' => ['required', 'string', 'max:255'],
            'penghasilan_bulanan' => ['required', 'integer', 'min:0'],
            'no_telepon' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'tanggal_bergabung' => ['required', 'date'],
        ], [
            'kode_anggota.required' => 'Kode anggota wajib diisi.',
            'kode_anggota.unique' => 'Kode anggota sudah digunakan.',
            'nama.required' => 'Nama anggota wajib diisi.',
            'nama.max' => 'Nama anggota maksimal 100 karakter.',
            'pekerjaan.required' => 'Pekerjaan wajib diisi.',
            'penghasilan_bulanan.required' => 'Penghasilan bulanan wajib diisi.',
            'penghasilan_bulanan.integer' => 'Penghasilan bulanan harus berupa angka bulat.',
            'penghasilan_bulanan.min' => 'Penghasilan bulanan tidak boleh negatif.',
            'no_telepon.max' => 'Nomor telepon maksimal 20 karakter.',
            'alamat.max' => 'Alamat maksimal 255 karakter.',
            'tanggal_bergabung.required' => 'Tanggal bergabung wajib diisi.',
            'tanggal_bergabung.date' => 'Format tanggal bergabung tidak valid.',
        ]);

        $anggota = new Anggota();
        $anggota->kode_anggota = $data['kode_anggota'];
        $anggota->nama = $data['nama'];
        $anggota->pekerjaan = $data['pekerjaan'];
        $anggota->penghasilan_bulanan = $data['penghasilan_bulanan'];
        $anggota->no_telepon = $data['no_telepon'] ?? null;
        $anggota->alamat = $data['alamat'] ?? null;
        $anggota->tanggal_bergabung = $data['tanggal_bergabung'];
        $anggota->save();

        return redirect()
            ->route('anggota')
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

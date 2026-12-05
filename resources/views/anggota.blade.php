@extends('layouts.app')
@section('judul', 'Anggota')

@section('isi')
<section class="pembuka reveal">
    <div>
        <p class="alineja">Buku anggota</p>
        <h1 class="judul-besar">Anggota koperasi.</h1>
    </div>
    <form class="pencarian" method="GET" action="{{ route('anggota') }}">
            <a class="tombol" href="{{ route('anggota.create') }}">
                + Tambah Anggota
            </a>
        <input class="lahan" type="search" name="q" value="{{ $cari }}" placeholder="Cari nama atau kode anggota…" aria-label="Cari anggota">
        <button class="tombol" type="submit">Cari</button>
    </form>
</section>

<section class="reveal">
        @if (session('success'))
            <p role="status">{{ session('success') }}</p>
        @endif
    <table class="ledger">
        <thead><tr><th>Kode</th><th>Nama</th><th>Pekerjaan</th><th>Penghasilan / bln</th><th>Bergabung</th><th>Pinjaman aktif</th><th>Plafon aktif</th></tr></thead>
        <tbody>
        @forelse ($daftar as $a)
            <tr>
                <td class="angka-tabel">{{ $a->kode_anggota }}</td>
                <td><strong>{{ $a->nama }}</strong><br><span class="sub">{{ $a->no_telepon }}</span></td>
                <td>{{ $a->pekerjaan }}</td>
                <td class="angka-tabel">{{ format_rp_penuh($a->penghasilan_bulanan) }}</td>
                <td class="angka-tabel">{{ $a->tanggal_bergabung->translatedFormat('d M Y') }}</td>
                <td class="angka-tabel">{{ $a->pinjaman_aktif_count }}</td>
                <td class="angka-tabel">{{ format_rp($a->plafon_aktif_sum ?? 0) }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="kosong">Tidak ada anggota yang cocok dengan pencarian.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="halaman-tautan">{{ $daftar->links('pagination::simple-default') }}</div>
</section>
@endsection

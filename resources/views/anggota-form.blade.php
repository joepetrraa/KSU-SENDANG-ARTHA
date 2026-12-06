@extends('layouts.app')

@section('judul', 'Tambah Anggota')

@section('isi')
<section class="pembuka reveal">
    <div>
        <p class="alineja">Buku anggota</p>
        <h1 class="judul-besar">Tambah anggota koperasi.</h1>
    </div>

    <a class="tombol" href="{{ route('anggota') }}">
        Kembali ke daftar
    </a>
</section>

<section class="reveal">
    <form method="POST" action="{{ route('anggota.store') }}">
        @csrf

        <p>
            <label for="kode_anggota">Kode anggota</label><br>
            <input class="lahan" id="kode_anggota" name="kode_anggota"
                   type="text" value="{{ old('kode_anggota') }}" required>
            @error('kode_anggota')
                <span role="alert">{{ $message }}</span>
            @enderror
        </p>

        <p>
            <label for="nama">Nama anggota</label><br>
            <input class="lahan" id="nama" name="nama"
                   type="text" value="{{ old('nama') }}" required>
            @error('nama')
                <span role="alert">{{ $message }}</span>
            @enderror
        </p>

        <p>
            <label for="no_telepon">Nomor telepon</label><br>
            <input class="lahan" id="no_telepon" name="no_telepon"
                   type="tel" value="{{ old('no_telepon') }}" autocomplete="tel">
            @error('no_telepon')
                <span role="alert">{{ $message }}</span>
            @enderror
        </p>

        <p>
            <label for="pekerjaan">Pekerjaan</label><br>
            <input class="lahan" id="pekerjaan" name="pekerjaan"
                   type="text" value="{{ old('pekerjaan') }}">
            @error('pekerjaan')
                <span role="alert">{{ $message }}</span>
            @enderror
        </p>

        <p>
            <label for="penghasilan_bulanan">Penghasilan per bulan (Rp)</label><br>
            <input class="lahan" id="penghasilan_bulanan" name="penghasilan_bulanan"
                   type="number" min="0" step="1"
                   value="{{ old('penghasilan_bulanan') }}" required>
            @error('penghasilan_bulanan')
                <span role="alert">{{ $message }}</span>
            @enderror
        </p>

        <p>
            <label for="tanggal_bergabung">Tanggal bergabung</label><br>
            <input class="lahan" id="tanggal_bergabung" name="tanggal_bergabung"
                   type="date" value="{{ old('tanggal_bergabung') }}" required>
            @error('tanggal_bergabung')
                <span role="alert">{{ $message }}</span>
            @enderror
        </p>

        <button class="tombol" type="submit">Simpan Anggota</button>
        <a href="{{ route('anggota') }}">Batal</a>
    </form>
</section>
@endsection

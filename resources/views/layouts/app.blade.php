<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('judul', 'Ringkasan') · SPK KSU Sendang Artha</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,420;9..144,520;9..144,600&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="masthead">
    <div class="masthead__dalam">
        <a class="wordmark" href="{{ route('dashboard') }}">
            <span class="wordmark__monogram" aria-hidden="true">SA</span>
            <span class="wordmark__teks">KSU Sendang Artha<small>Sistem pendukung keputusan</small></span>
        </a>
        <nav class="navigasi">
            <a href="{{ route('dashboard') }}" @class(['navigasi__tautan', 'aktif' => request()->routeIs('dashboard')])>Ringkasan</a>
            <a href="{{ route('anggota') }}" @class(['navigasi__tautan', 'aktif' => request()->routeIs('anggota*')])>Anggota</a>
            <a href="{{ route('pinjaman.index') }}" @class(['navigasi__tautan', 'aktif' => request()->routeIs('pinjaman*')])>Pinjaman</a>
            <a href="{{ route('prediksi') }}" @class(['navigasi__tautan', 'aktif' => request()->routeIs('prediksi')])>Prediksi Gagal Bayar</a>
            <a href="{{ route('prioritas') }}" @class(['navigasi__tautan', 'aktif' => request()->routeIs('prioritas')])>Prioritas Penagihan</a>
        </nav>
        <div class="masthead__kanan">
            @unless ($modelAktif)
                <span class="denyut denyut--mati"><span class="denyut__titik"></span>Model belum dilatih</span>
            @else
                <span class="denyut"><span class="denyut__titik"></span>Model aktif</span>
            @endunless
            <form method="POST" action="{{ route('keluar') }}">@csrf
                <button type="submit" class="tombol-tautan">Keluar</button>
            </form>
        </div>
    </div>
</header>

<main class="halaman">
    @yield('isi')
</main>

<footer class="kaki">
    <div class="kaki__dalam">
        <span>Pengembangan SPK — prediksi gagal bayar &amp; prioritas penagihan</span>
        <span>KSU Sendang Artha · {{ now()->translatedFormat('Y') }}</span>
    </div>
</footer>

<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>

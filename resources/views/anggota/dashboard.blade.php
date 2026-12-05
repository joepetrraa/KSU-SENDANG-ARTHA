<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Anggota - KSU Sendang Artha</title>

    <link rel="stylesheet" href="{{ asset('css/app.css') }}">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f1f5f9;
            font-family: Arial, sans-serif;
            color: #172033;
        }

        .navbar {
            background: #17243a;
            color: white;
            padding: 18px 6%;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .brand {
            font-size: 19px;
            font-weight: bold;
        }

        .brand small {
            display: block;
            font-size: 12px;
            color: #cbd5e1;
            margin-top: 4px;
            font-weight: normal;
        }

        .logout button {
            background: #334155;
            color: white;
            border: 0;
            padding: 10px 16px;
            border-radius: 7px;
            cursor: pointer;
        }

        .container {
            width: 90%;
            max-width: 1150px;
            margin: 35px auto;
        }

        .welcome {
            margin-bottom: 25px;
        }

        .welcome h1 {
            margin-bottom: 8px;
            font-size: 28px;
        }

        .welcome p {
            color: #64748b;
        }

        /* RINGKASAN KEUANGAN */

        .cards {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 30px;
        }

        .card {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 22px;
        }

        .card .label {
            color: #64748b;
            font-size: 14px;
        }

        .card h2 {
            margin: 12px 0 0;
            font-size: 23px;
            overflow-wrap: anywhere;
        }

        /* PROFIL ANGGOTA */

        .profile,
        .loan-section {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 22px;
        }

        .profile h3,
        .loan-section h3 {
            margin-top: 0;
        }

        .profile-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .profile-item span {
            display: block;
            color: #64748b;
            font-size: 13px;
            margin-bottom: 6px;
        }

        .profile-item strong {
            font-size: 15px;
            overflow-wrap: anywhere;
        }

        /* TABEL */

        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
        }

        th,
        td {
            padding: 13px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
            font-size: 14px;
            vertical-align: middle;
        }

        th {
            background: #f8fafc;
            color: #475569;
            white-space: nowrap;
        }

        .empty {
            color: #64748b;
            padding: 20px 0;
        }

        /* STATUS PENGAJUAN */

        .status-card {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 18px;
            background: #fff;
        }

        .status-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 15px;
        }

        .status-header strong {
            font-size: 16px;
        }

        .status-badge {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            white-space: nowrap;
        }

        .status-menunggu {
            background: #fef3c7;
            color: #92400e;
        }

        .status-disetujui {
            background: #dcfce7;
            color: #166534;
        }

        .status-ditolak {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-lunas {
            background: #dbeafe;
            color: #1e40af;
        }

        .status-bermasalah {
            background: #ffe4e6;
            color: #9f1239;
        }

        .status-info {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 15px;
            margin: 15px 0;
        }

        .status-info span {
            display: block;
            font-size: 12px;
            color: #64748b;
            margin-bottom: 5px;
        }

        .status-info strong {
            font-size: 14px;
            overflow-wrap: anywhere;
        }

        .decision-note {
            margin-top: 15px;
            padding: 14px;
            background: #f8fafc;
            border-radius: 8px;
            border-left: 4px solid #64748b;
            font-size: 14px;
            line-height: 1.6;
        }

        .decision-note p {
            margin: 8px 0 0;
        }

        .decision-note.rejected {
            background: #fff1f2;
            border-left-color: #dc2626;
        }

        .decision-note.approved {
            background: #f0fdf4;
            border-left-color: #16a34a;
        }

        .schedule-title {
            margin: 22px 0 12px;
            font-size: 16px;
        }

        .schedule-table {
            min-width: 720px;
        }

        .payment-paid {
            color: #15803d;
            font-weight: bold;
        }

        .payment-late {
            color: #dc2626;
            font-weight: bold;
        }

        .payment-unpaid {
            color: #a16207;
            font-weight: bold;
        }

        .divider {
            border: 0;
            border-top: 1px solid #e2e8f0;
            margin: 20px 0;
        }

        .section-description {
            color: #64748b;
            font-size: 13px;
            line-height: 1.6;
            margin-top: -8px;
            margin-bottom: 20px;
        }

        /* FORM PENGAJUAN PINJAMAN */

        .application-form {
            margin-top: 18px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .form-group {
            margin-bottom: 16px;
            min-width: 0;
        }

        .form-group label {
            display: block;
            color: #334155;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .form-group input:not([type="checkbox"]),
        .form-group select {
            width: 100%;
            min-height: 44px;
            padding: 11px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #fff;
            color: #172033;
            font: inherit;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: 2px solid #93c5fd;
            border-color: #2563eb;
        }

        .form-help {
            display: block;
            color: #64748b;
            font-size: 12px;
            margin-top: 6px;
            line-height: 1.5;
        }

        .checkbox-row {
            display: flex;
            align-items: center;
            gap: 9px;
            margin: 4px 0 18px;
            color: #334155;
            font-size: 14px;
        }

        .checkbox-row input {
            width: 16px;
            height: 16px;
        }

        .btn-ajukan {
            border: 0;
            border-radius: 8px;
            padding: 12px 20px;
            background: #17243a;
            color: #fff;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-ajukan:hover {
            background: #263d60;
        }

        .btn-ajukan:disabled {
            background: #94a3b8;
            cursor: not-allowed;
        }

        /* PESAN NOTIFIKASI */

        .alert-success,
        .alert-error {
            padding: 13px 15px;
            border-radius: 8px;
            margin: 14px 0;
            font-size: 14px;
        }

        .alert-success {
            color: #166534;
            background: #dcfce7;
            border: 1px solid #bbf7d0;
        }

        .alert-error {
            color: #991b1b;
            background: #fee2e2;
            border: 1px solid #fecaca;
        }

        .alert-error ul {
            margin: 8px 0 0;
            padding-left: 20px;
        }

        /* BUNGA TETAP */

        .bunga-tetap {
            background: #f0fdf4 !important;
            border-color: #bbf7d0 !important;
            color: #166534 !important;
            font-weight: bold !important;
            cursor: default;
        }

        /* SIMULASI ANGSURAN */

        .simulasi-pinjaman {
            background: #f8fafc;
            border: 1px solid #dbe3ed;
            border-radius: 12px;
            padding: 22px;
            margin: 20px 0;
        }

        .simulasi-pinjaman h4 {
            margin: 0 0 8px;
            color: #17243a;
            font-size: 17px;
        }

        .simulasi-description {
            color: #64748b;
            font-size: 13px;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .simulasi-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }

        .simulasi-item {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 15px;
        }

        .simulasi-item span {
            display: block;
            color: #64748b;
            font-size: 13px;
            margin-bottom: 8px;
        }

        .simulasi-item strong {
            color: #17243a;
            font-size: 17px;
            overflow-wrap: anywhere;
        }

        .simulasi-total {
            background: #17243a;
            color: #fff;
            border-radius: 10px;
            padding: 20px;
            margin-top: 18px;
        }

        .simulasi-total span {
            display: block;
            color: #cbd5e1;
            font-size: 13px;
            margin-bottom: 8px;
        }

        .simulasi-total strong {
            font-size: 27px;
            overflow-wrap: anywhere;
        }

        .simulasi-total small {
            display: block;
            margin-top: 8px;
            color: #cbd5e1;
            font-size: 12px;
        }

        .simulasi-catatan {
            color: #64748b;
            font-size: 12px;
            line-height: 1.6;
            margin: 14px 0 0;
        }

        /* RESPONSIVE MOBILE */

        @media (max-width: 750px) {

            .cards,
            .profile-grid,
            .status-info,
            .form-grid,
            .simulasi-grid {
                grid-template-columns: 1fr;
            }

            .welcome h1 {
                font-size: 23px;
            }

            .container {
                width: 92%;
                margin-top: 25px;
            }

            .profile,
            .loan-section {
                padding: 18px;
            }

            .navbar {
                padding: 16px 4%;
            }

            .brand {
                font-size: 16px;
            }

            .simulasi-pinjaman {
                padding: 16px;
            }

            .simulasi-total strong {
                font-size: 23px;
            }

            .btn-ajukan {
                width: 100%;
            }
        }

    </style>
</head>

<body>

{{-- NAVBAR --}}

<header class="navbar">

    <div class="brand">
        KSU SENDANG ARTHA
        <small>Portal Anggota</small>
    </div>

    <form
        class="logout"
        method="POST"
        action="{{ route('keluar') }}"
    >
        @csrf

        <button type="submit">
            Keluar
        </button>

    </form>

</header>

<main class="container">

    {{-- SAMBUTAN --}}

    <section class="welcome">

        <h1>
            Selamat Datang, {{ $anggota->nama }}!
        </h1>

        <p>
            Berikut ringkasan informasi keanggotaan
            dan pinjaman Anda.
        </p>

    </section>

    {{-- RINGKASAN KEUANGAN --}}

    <section class="cards">

        <div class="card">

            <div class="label">
                Total Pinjaman Disetujui
            </div>

            <h2>
                Rp {{ number_format($totalPinjaman, 0, ',', '.') }}
            </h2>

        </div>

        <div class="card">

            <div class="label">
                Sisa Pinjaman
            </div>

            <h2>
                Rp {{ number_format($totalSisaPinjaman, 0, ',', '.') }}
            </h2>

        </div>

        <div class="card">

            <div class="label">
                Total Tunggakan
            </div>

            <h2>
                Rp {{ number_format($totalTunggakan, 0, ',', '.') }}
            </h2>

        </div>

    </section>

    {{-- INFORMASI ANGGOTA --}}

    <section class="profile">

        <h3>Informasi Anggota</h3>

        <div class="profile-grid">

            <div class="profile-item">

                <span>Kode Anggota</span>

                <strong>
                    {{ $anggota->kode_anggota }}
                </strong>

            </div>

            <div class="profile-item">

                <span>Nama Lengkap</span>

                <strong>
                    {{ $anggota->nama }}
                </strong>

            </div>

            <div class="profile-item">

                <span>Pekerjaan</span>

                <strong>
                    {{ $anggota->pekerjaan ?? '-' }}
                </strong>

            </div>

            <div class="profile-item">

                <span>Nomor Telepon</span>

                <strong>
                    {{ $anggota->no_telepon ?? '-' }}
                </strong>

            </div>

            <div class="profile-item">

                <span>Penghasilan Bulanan</span>

                <strong>
                    Rp {{ number_format($anggota->penghasilan_bulanan ?? 0, 0, ',', '.') }}
                </strong>

            </div>

            <div class="profile-item">

                <span>Alamat</span>

                <strong>
                    {{ $anggota->alamat ?? '-' }}
                </strong>

            </div>

        </div>

    </section>

    {{-- FORM PENGAJUAN PINJAMAN --}}

    <section class="loan-section">

        <h3>Ajukan Pinjaman Baru</h3>

        <p class="section-description">

            Ajukan pinjaman dengan bunga tetap
            {{ $bungaTetap }}% per bulan.

            Pilih nominal dan jangka waktu sesuai
            kebutuhan Anda.

            Pengajuan akan diperiksa oleh
            Admin KSU Sendang Artha.

        </p>

        {{-- NOTIFIKASI BERHASIL --}}

        @if (session('success'))

            <div class="alert-success" role="status">

                {{ session('success') }}

            </div>

        @endif

        {{-- NOTIFIKASI ERROR --}}

        @if (session('error'))

            <div class="alert-error" role="alert">

                {{ session('error') }}

            </div>

        @endif

        {{-- VALIDASI --}}

        @if ($errors->any())

            <div class="alert-error" role="alert">

                <strong>
                    Periksa kembali data pengajuan:
                </strong>

                <ul>

                    @foreach ($errors->all() as $error)

                        <li>{{ $error }}</li>

                    @endforeach

                </ul>

            </div>

        @endif

        <form
            id="formPengajuan"
            class="application-form"
            action="{{ route('anggota.pinjaman.store') }}"
            method="POST"
        >

            @csrf

            <div class="form-grid">

                {{-- NOMINAL PINJAMAN --}}

                <div class="form-group">

                    <label for="jumlah_pinjaman">
                        Jumlah Pinjaman (Rp)
                    </label>

                    <input
                        id="jumlah_pinjaman"
                        type="number"
                        name="jumlah_pinjaman"
                        min="{{ $pinjamanMinimal }}"
                        max="{{ $pinjamanMaksimal }}"
                        step="1"
                        value="{{ old('jumlah_pinjaman') }}"
                        placeholder="Contoh: 5000000"
                        required
                    >

                    <small class="form-help">

                        Minimal Rp{{ number_format($pinjamanMinimal, 0, ',', '.') }}

                        dan maksimal Rp{{ number_format($pinjamanMaksimal, 0, ',', '.') }}.

                    </small>

                </div>

                {{-- JANGKA WAKTU PINJAMAN --}}

                <div class="form-group">

                    <label for="tenor_bulan">
                        Jangka Waktu Pinjaman
                    </label>

                    <select
                        id="tenor_bulan"
                        name="tenor_bulan"
                        required
                    >

                        <option value="">
                            Pilih jangka waktu
                        </option>

                        @for ($tenor = $tenorMinimal; $tenor <= $tenorMaksimal; $tenor++)

                            <option
                                value="{{ $tenor }}"
                                {{ (string) old('tenor_bulan') === (string) $tenor ? 'selected' : '' }}
                            >

                                {{ $tenor }} bulan

                            </option>

                        @endfor

                    </select>

                    <small class="form-help">

                        Pilih jangka waktu sesuai
                        kemampuan pembayaran.

                    </small>

                </div>

                {{-- BUNGA TETAP 2 PERSEN --}}

                <div class="form-group">

                    <label for="bunga_tetap">
                        Suku Bunga Pinjaman
                    </label>

                    <input
                        id="bunga_tetap"
                        class="bunga-tetap"
                        type="text"
                        value="{{ $bungaTetap }}% per bulan"
                        readonly
                    >

                    <small class="form-help">

                        Bunga flat tetap dan tidak
                        dapat diubah oleh anggota.

                    </small>

                </div>

                {{-- TUJUAN PINJAMAN --}}

                <div class="form-group">

                    <label for="tujuan">
                        Tujuan Pinjaman
                    </label>

                    <input
                        id="tujuan"
                        type="text"
                        name="tujuan"
                        maxlength="100"
                        value="{{ old('tujuan') }}"
                        placeholder="Contoh: Modal usaha"
                        required
                    >

                </div>

            </div>

            {{-- JAMINAN --}}

            <label class="checkbox-row" for="jaminan">

                <input
                    id="jaminan"
                    type="checkbox"
                    name="jaminan"
                    value="1"
                    {{ old('jaminan') ? 'checked' : '' }}
                >

                Menggunakan jaminan

            </label>

            {{-- SIMULASI ANGSURAN OTOMATIS --}}

            <div class="simulasi-pinjaman" aria-live="polite">

                <h4>Simulasi Angsuran Pinjaman</h4>

                <p class="simulasi-description">

                    Perhitungan otomatis berdasarkan
                    nominal pinjaman, jangka waktu,
                    dan bunga tetap
                    {{ $bungaTetap }}% per bulan.

                </p>

                <div class="simulasi-grid">

                    <div class="simulasi-item">

                        <span>Pokok Pinjaman</span>

                        <strong id="simulasiPokok">
                            Rp 0
                        </strong>

                    </div>

                    <div class="simulasi-item">

                        <span>Jangka Waktu</span>

                        <strong id="simulasiTenor">
                            0 bulan
                        </strong>

                    </div>

                    <div class="simulasi-item">

                        <span>Pokok Per Bulan</span>

                        <strong id="simulasiPokokBulanan">
                            Rp 0
                        </strong>

                    </div>

                    <div class="simulasi-item">

                        <span>Bunga Per Bulan</span>

                        <strong id="simulasiBungaBulanan">
                            Rp 0
                        </strong>

                    </div>

                    <div class="simulasi-item">

                        <span>Total Bunga</span>

                        <strong id="simulasiTotalBunga">
                            Rp 0
                        </strong>

                    </div>

                    <div class="simulasi-item">

                        <span>Total Kewajiban</span>

                        <strong id="simulasiTotalKewajiban">
                            Rp 0
                        </strong>

                    </div>

                </div>

                <div class="simulasi-total">

                    <span>
                        Estimasi Angsuran Per Bulan
                    </span>

                    <strong id="simulasiAngsuran">
                        Rp 0
                    </strong>

                    <small>

                        Angsuran pokok ditambah bunga
                        setiap bulan.

                    </small>

                </div>

                <p class="simulasi-catatan">

                    Simulasi menggunakan bunga flat
                    {{ $bungaTetap }}% per bulan.

                    Angsuran terakhir dapat berbeda
                    karena pembulatan.

                    Perhitungan belum termasuk
                    biaya administrasi.

                    Jadwal angsuran resmi dibuat
                    setelah pengajuan disetujui Admin.

                </p>

            </div>

            {{-- TOMBOL PENGAJUAN --}}

            <button
                id="btnAjukan"
                type="submit"
                class="btn-ajukan"
            >

                Kirim Pengajuan Pinjaman

            </button>

        </form>

    </section>

    {{-- STATUS PENGAJUAN PINJAMAN --}}

    <section class="loan-section">

        <h3>Status Pengajuan Pinjaman</h3>

        <p class="section-description">

            Pantau proses pengajuan dan keputusan
            Admin KSU Sendang Artha.

        </p>

        @if ($pinjaman->isEmpty())

            <p class="empty">

                Belum ada pengajuan pinjaman.
                Silakan ajukan pinjaman melalui
                formulir di atas.

            </p>

        @else

            @foreach ($pinjaman as $item)

                <div class="status-card">

                    {{-- IDENTITAS PINJAMAN --}}

                    <div class="status-header">

                        <strong>
                            {{ $item->kode_pinjaman }}
                        </strong>

                        @if ($item->status === 'menunggu')

                            <span class="status-badge status-menunggu">
                                Menunggu Persetujuan
                            </span>

                        @elseif ($item->status === 'berjalan')

                            <span class="status-badge status-disetujui">
                                Disetujui
                            </span>

                        @elseif ($item->status === 'ditolak')

                            <span class="status-badge status-ditolak">
                                Ditolak
                            </span>

                        @elseif ($item->status === 'lunas')

                            <span class="status-badge status-lunas">
                                Lunas
                            </span>

                        @elseif ($item->status === 'gagal')

                            <span class="status-badge status-bermasalah">
                                Bermasalah
                            </span>

                        @else

                            <span class="status-badge status-menunggu">
                                {{ ucfirst($item->status) }}
                            </span>

                        @endif

                    </div>

                    {{-- INFORMASI PINJAMAN --}}

                    <div class="status-info">

                        <div>

                            <span>Jumlah Pengajuan</span>

                            <strong>

                                Rp {{ number_format($item->jumlah_pinjaman, 0, ',', '.') }}

                            </strong>

                        </div>

                        <div>

                            <span>Tenor Pinjaman</span>

                            <strong>

                                {{ $item->tenor_bulan }} bulan

                            </strong>

                        </div>

                        <div>

                            <span>Suku Bunga</span>

                            <strong>

                                {{ number_format($item->bunga_persen, 2, ',', '.') }}%

                                @if ($item->metode_bunga === 'flat_bulanan')

                                    per bulan

                                @else

                                    total

                                @endif

                            </strong>

                        </div>

                        <div>

                            <span>Tujuan Pinjaman</span>

                            <strong>

                                {{ $item->tujuan }}

                            </strong>

                        </div>

                        <div>

                            <span>Total Bunga</span>

                            <strong>

                                Rp {{ number_format($item->totalBunga(), 0, ',', '.') }}

                            </strong>

                        </div>

                        <div>

                            <span>Total Kewajiban</span>

                            <strong>

                                Rp {{ number_format($item->totalKewajiban(), 0, ',', '.') }}

                            </strong>

                        </div>

                        <div>

                            <span>Estimasi Angsuran Per Bulan</span>

                            <strong>

                                Rp {{ number_format($item->angsuranBulanan(), 0, ',', '.') }}

                            </strong>

                        </div>

                        <div>

                            <span>Jaminan</span>

                            <strong>

                                {{ $item->jaminan ? 'Ada' : 'Tidak Ada' }}

                            </strong>

                        </div>

                        <div>

                            <span>Tanggal Pengajuan</span>

                            <strong>

                                {{ $item->created_at ? $item->created_at->translatedFormat('d M Y') : '-' }}

                            </strong>

                        </div>

                        <div>

                            <span>Tanggal Mulai Pinjaman</span>

                            <strong>

                                {{ $item->tanggal_mulai ? $item->tanggal_mulai->translatedFormat('d M Y') : 'Belum ditentukan' }}

                            </strong>

                        </div>

                    </div>

                    {{-- KEPUTUSAN ADMIN --}}

                    @if ($item->status === 'menunggu')

                        <div class="decision-note">

                            <strong>
                                Pengajuan sedang diproses.
                            </strong>

                            <p>

                                Pengajuan pinjaman Anda
                                sedang menunggu pemeriksaan
                                dan keputusan dari Admin.

                                Silakan menunggu informasi
                                selanjutnya.

                            </p>

                        </div>

                    @elseif ($item->status === 'ditolak')

                        <div class="decision-note rejected">

                            <strong>
                                Pengajuan belum dapat disetujui.
                            </strong>

                            <p>

                                <strong>Catatan Admin:</strong>

                                {{ $item->catatan_admin ?: 'Tidak ada keterangan tambahan.' }}

                            </p>

                            @if ($item->tanggal_keputusan)

                                <p>

                                    Tanggal keputusan:

                                    {{ $item->tanggal_keputusan->translatedFormat('d M Y') }}

                                </p>

                            @endif

                        </div>

                    @elseif ($item->status === 'gagal')

                        <div class="decision-note rejected">

                            <strong>
                                Pinjaman berstatus bermasalah.
                            </strong>

                            <p>

                                Silakan hubungi Admin koperasi
                                untuk mendapatkan informasi
                                mengenai penyelesaian kewajiban.

                            </p>

                        </div>

                    @elseif ($item->sudahDisetujui())

                        <div class="decision-note approved">

                            <strong>

                                {{ $item->status === 'lunas' ? 'Pinjaman telah lunas.' : 'Pengajuan pinjaman telah disetujui.' }}

                            </strong>

                            <p>

                                {{ $item->catatan_admin ?: 'Pengajuan Anda telah disetujui oleh Admin.' }}

                            </p>

                            @if ($item->tanggal_keputusan)

                                <p>

                                    Tanggal keputusan:

                                    {{ $item->tanggal_keputusan->translatedFormat('d M Y') }}

                                </p>

                            @endif

                        </div>

                    @endif

                    {{-- JADWAL ANGSURAN --}}

                    @if ($item->sudahDisetujui() || $item->status === 'gagal')

                        <hr class="divider">

                        <h4 class="schedule-title">

                            Jadwal Angsuran Pinjaman

                        </h4>

                        @if ($item->angsuran->isEmpty())

                            <p class="empty">

                                Jadwal angsuran belum tersedia.

                                Silakan hubungi Admin koperasi.

                            </p>

                        @else

                            <div class="table-wrap">

                                <table class="schedule-table">

                                    <thead>

                                        <tr>

                                            <th>Angsuran Ke</th>

                                            <th>Jatuh Tempo</th>

                                            <th>Jumlah Tagihan</th>

                                            <th>Jumlah Dibayar</th>

                                            <th>Sisa Tagihan</th>

                                            <th>Status</th>

                                        </tr>

                                    </thead>

                                    <tbody>

                                        @foreach ($item->angsuran as $a)

                                            @php

                                                $sisaTagihan = max(
                                                    0,
                                                    (float) $a->jumlah_tagihan -
                                                    (float) $a->jumlah_bayar
                                                );

                                            @endphp

                                            <tr>

                                                <td>

                                                    {{ $a->angsuran_ke }}

                                                </td>

                                                <td>

                                                    {{ $a->jatuh_tempo ? $a->jatuh_tempo->translatedFormat('d M Y') : '-' }}

                                                </td>

                                                <td>

                                                    Rp {{ number_format($a->jumlah_tagihan, 0, ',', '.') }}

                                                </td>

                                                <td>

                                                    Rp {{ number_format($a->jumlah_bayar, 0, ',', '.') }}

                                                </td>

                                                <td>

                                                    Rp {{ number_format($sisaTagihan, 0, ',', '.') }}

                                                </td>

                                                <td>

                                                    @if ($sisaTagihan <= 0)

                                                        <span class="payment-paid">

                                                            Lunas

                                                        </span>

                                                    @elseif ($a->jatuh_tempo && $a->telat())

                                                        <span class="payment-late">

                                                            Terlambat

                                                        </span>

                                                    @else

                                                        <span class="payment-unpaid">

                                                            Belum Lunas

                                                        </span>

                                                    @endif

                                                </td>

                                            </tr>

                                        @endforeach

                                    </tbody>

                                </table>

                            </div>

                        @endif

                    @endif

                </div>

            @endforeach

        @endif

    </section>

    {{-- RINGKASAN RIWAYAT PINJAMAN --}}

    <section class="loan-section">

        <h3>Ringkasan Riwayat Pinjaman</h3>

        @if ($pinjaman->isEmpty())

            <p class="empty">

                Belum ada data pinjaman.

            </p>

        @else

            <div class="table-wrap">

                <table>

                    <thead>

                        <tr>

                            <th>No.</th>

                            <th>Kode Pinjaman</th>

                            <th>Jumlah Pinjaman</th>

                            <th>Tenor</th>

                            <th>Bunga</th>

                            <th>Estimasi Angsuran Bulanan</th>

                            <th>Sisa Pinjaman</th>

                            <th>Status</th>

                        </tr>

                    </thead>

                    <tbody>

                        @foreach ($pinjaman as $index => $item)

                            <tr>

                                <td>

                                    {{ $index + 1 }}

                                </td>

                                <td>

                                    {{ $item->kode_pinjaman }}

                                </td>

                                <td>

                                    Rp {{ number_format($item->jumlah_pinjaman, 0, ',', '.') }}

                                </td>

                                <td>

                                    {{ $item->tenor_bulan }} bulan

                                </td>

                                <td>

                                    {{ number_format($item->bunga_persen, 2, ',', '.') }}%

                                    @if ($item->metode_bunga === 'flat_bulanan')

                                        / bulan

                                    @else

                                        total

                                    @endif

                                </td>

                                <td>

                                    Rp {{ number_format($item->angsuranBulanan(), 0, ',', '.') }}

                                </td>

                                <td>

                                    @if ($item->status === 'menunggu' || $item->status === 'ditolak')

                                        -

                                    @elseif ($item->status === 'gagal')

                                        @if ($item->angsuran->isNotEmpty())

                                            Rp {{ number_format($item->angsuran->sum(fn ($a) => max(0, $a->jumlah_tagihan - $a->jumlah_bayar)), 0, ',', '.') }}

                                        @else

                                            Hubungi Admin

                                        @endif

                                    @else

                                        Rp {{ number_format($item->sisaPinjaman(), 0, ',', '.') }}

                                    @endif

                                </td>

                                <td>

                                    @if ($item->status === 'menunggu')

                                        <span class="status-badge status-menunggu">

                                            Menunggu

                                        </span>

                                    @elseif ($item->status === 'berjalan')

                                        <span class="status-badge status-disetujui">

                                            Berjalan

                                        </span>

                                    @elseif ($item->status === 'ditolak')

                                        <span class="status-badge status-ditolak">

                                            Ditolak

                                        </span>

                                    @elseif ($item->status === 'lunas')

                                        <span class="status-badge status-lunas">

                                            Lunas

                                        </span>

                                    @elseif ($item->status === 'gagal')

                                        <span class="status-badge status-bermasalah">

                                            Gagal

                                        </span>

                                    @else

                                        <span class="status-badge status-menunggu">

                                            {{ ucfirst($item->status) }}

                                        </span>

                                    @endif

                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        @endif

    </section>

</main>

{{-- JAVASCRIPT SIMULASI PINJAMAN --}}

<script>

    document.addEventListener('DOMContentLoaded', function () {

        const inputPinjaman =
            document.getElementById('jumlah_pinjaman');

        const inputTenor =
            document.getElementById('tenor_bulan');

        const formPengajuan =
            document.getElementById('formPengajuan');

        const btnAjukan =
            document.getElementById('btnAjukan');

        // Ketentuan pinjaman dari controller Laravel.

        const bungaPersen =
            Number(@json($bungaTetap));

        const bungaTetap =
            bungaPersen / 100;

        const pinjamanMinimal =
            Number(@json($pinjamanMinimal));

        const pinjamanMaksimal =
            Number(@json($pinjamanMaksimal));

        const tenorMinimal =
            Number(@json($tenorMinimal));

        const tenorMaksimal =
            Number(@json($tenorMaksimal));

        let sedangMengirim = false;

        // Format mata uang Rupiah.

        function formatRupiah(angka) {

            return 'Rp ' + new Intl.NumberFormat(
                'id-ID',
                {
                    maximumFractionDigits: 0
                }
            ).format(angka);

        }

        // Menampilkan hasil simulasi.

        function tampilkan(id, nilai) {

            document.getElementById(id).textContent = nilai;

        }

        // Mengosongkan simulasi.

        function resetSimulasi() {

            tampilkan(
                'simulasiPokok',
                'Rp 0'
            );

            tampilkan(
                'simulasiTenor',
                '0 bulan'
            );

            tampilkan(
                'simulasiPokokBulanan',
                'Rp 0'
            );

            tampilkan(
                'simulasiBungaBulanan',
                'Rp 0'
            );

            tampilkan(
                'simulasiTotalBunga',
                'Rp 0'
            );

            tampilkan(
                'simulasiTotalKewajiban',
                'Rp 0'
            );

            tampilkan(
                'simulasiAngsuran',
                'Rp 0'
            );

        }

        // Perhitungan bunga flat per bulan.

        function hitungSimulasi() {

            const pokok =
                Number(inputPinjaman.value);

            const tenor =
                Number(inputTenor.value);

            // Validasi nominal pinjaman.

            const nominalValid =
                Number.isInteger(pokok) &&
                pokok >= pinjamanMinimal &&
                pokok <= pinjamanMaksimal;

            // Validasi jangka waktu.

            const tenorValid =
                Number.isInteger(tenor) &&
                tenor >= tenorMinimal &&
                tenor <= tenorMaksimal;

            if (!nominalValid || !tenorValid) {

                resetSimulasi();

                btnAjukan.disabled = true;

                return false;

            }

            // RUMUS 1:
            // Pokok per bulan = pokok / tenor.

            const pokokBulanan =
                pokok / tenor;

            // RUMUS 2:
            // Bunga per bulan = pokok x 2%.

            const bungaBulanan =
                pokok * bungaTetap;

            // RUMUS 3:
            // Total bunga = bunga bulanan x tenor.

            const totalBunga =
                bungaBulanan * tenor;

            // RUMUS 4:
            // Total kewajiban = pokok + total bunga.

            const totalKewajiban =
                pokok + totalBunga;

            // RUMUS 5:
            // Angsuran bulanan = total kewajiban / tenor.

            const angsuranBulanan =
                totalKewajiban / tenor;

            // Menampilkan nominal pokok.

            tampilkan(
                'simulasiPokok',
                formatRupiah(pokok)
            );

            // Menampilkan tenor.

            tampilkan(
                'simulasiTenor',
                tenor + ' bulan'
            );

            // Menampilkan pokok bulanan.

            tampilkan(
                'simulasiPokokBulanan',
                formatRupiah(pokokBulanan)
            );

            // Menampilkan bunga bulanan.

            tampilkan(
                'simulasiBungaBulanan',
                formatRupiah(bungaBulanan)
            );

            // Menampilkan total bunga.

            tampilkan(
                'simulasiTotalBunga',
                formatRupiah(totalBunga)
            );

            // Menampilkan total kewajiban.

            tampilkan(
                'simulasiTotalKewajiban',
                formatRupiah(totalKewajiban)
            );

            // Menampilkan estimasi angsuran.

            tampilkan(
                'simulasiAngsuran',
                formatRupiah(angsuranBulanan)
            );

            btnAjukan.disabled = sedangMengirim;

            return true;

        }

        // Menghitung otomatis saat nominal berubah.

        inputPinjaman.addEventListener(
            'input',
            hitungSimulasi
        );

        // Menghitung otomatis saat tenor berubah.

        inputTenor.addEventListener(
            'change',
            hitungSimulasi
        );

        // Mencegah pengiriman form berulang.

        formPengajuan.addEventListener(
            'submit',
            function (event) {

                if (sedangMengirim) {

                    event.preventDefault();

                    return;

                }

                if (
                    !hitungSimulasi() ||
                    !formPengajuan.checkValidity()
                ) {

                    event.preventDefault();

                    formPengajuan.reportValidity();

                    return;

                }

                sedangMengirim = true;

                btnAjukan.disabled = true;

                btnAjukan.textContent =
                    'Mengirim pengajuan...';

            }
        );

        // Mengaktifkan tombol kembali saat halaman dibuka ulang.

        window.addEventListener(
            'pageshow',
            function () {

                sedangMengirim = false;

                btnAjukan.textContent =
                    'Kirim Pengajuan Pinjaman';

                hitungSimulasi();

            }
        );

        // Menjalankan simulasi ketika halaman dibuka.

        hitungSimulasi();

    });

</script>

</body>
</html>
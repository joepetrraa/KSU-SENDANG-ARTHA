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

        .cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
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
        }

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
            grid-template-columns: repeat(2, 1fr);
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
        }

        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
        }

        th, td {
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
            grid-template-columns: repeat(2, 1fr);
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

        @media(max-width: 750px) {
            .cards {
                grid-template-columns: 1fr;
            }

            .profile-grid,
            .status-info,
            .form-grid {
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
        }
    </style>
</head>

<body>

<header class="navbar">
    <div class="brand">
        KSU SENDANG ARTHA
        <small>Portal Anggota</small>
    </div>

    <form class="logout" method="POST" action="{{ route('keluar') }}">
        @csrf
        <button type="submit">Keluar</button>
    </form>
</header>

<main class="container">

    {{-- SAMBUTAN --}}
    <section class="welcome">
        <h1>Selamat Datang, {{ $anggota->nama }}!</h1>
        <p>Berikut ringkasan informasi keanggotaan dan pinjaman Anda.</p>
    </section>

    {{-- RINGKASAN KEUANGAN --}}
    <section class="cards">

        <div class="card">
            <div class="label">Total Pinjaman Disetujui</div>
            <h2>Rp {{ number_format($totalPinjaman, 0, ',', '.') }}</h2>
        </div>

        <div class="card">
            <div class="label">Sisa Pinjaman</div>
            <h2>Rp {{ number_format($totalSisaPinjaman, 0, ',', '.') }}</h2>
        </div>

        <div class="card">
            <div class="label">Total Tunggakan</div>
            <h2>Rp {{ number_format($totalTunggakan, 0, ',', '.') }}</h2>
        </div>

    </section>

    {{-- INFORMASI ANGGOTA --}}
    <section class="profile">
        <h3>Informasi Anggota</h3>

        <div class="profile-grid">

            <div class="profile-item">
                <span>Kode Anggota</span>
                <strong>{{ $anggota->kode_anggota }}</strong>
            </div>

            <div class="profile-item">
                <span>Nama Lengkap</span>
                <strong>{{ $anggota->nama }}</strong>
            </div>

            <div class="profile-item">
                <span>Pekerjaan</span>
                <strong>{{ $anggota->pekerjaan ?? '-' }}</strong>
            </div>

            <div class="profile-item">
                <span>Nomor Telepon</span>
                <strong>{{ $anggota->no_telepon ?? '-' }}</strong>
            </div>

            <div class="profile-item">
                <span>Penghasilan Bulanan</span>
                <strong>
                    Rp {{ number_format($anggota->penghasilan_bulanan ?? 0, 0, ',', '.') }}
                </strong>
            </div>

            <div class="profile-item">
                <span>Alamat</span>
                <strong>{{ $anggota->alamat ?? '-' }}</strong>
            </div>

        </div>
    </section>

    {{-- FORM PENGAJUAN PINJAMAN --}}
    <section class="loan-section">
        <h3>Ajukan Pinjaman Baru</h3>
        <p class="section-description">
            Isi formulir berikut untuk mengirim pengajuan pinjaman kepada Admin KSU Sendang Artha.
            Pengajuan akan berstatus menunggu sampai diperiksa oleh Admin.
        </p>

        @if (session('success'))
            <div class="alert-success" role="status">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="alert-error" role="alert">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert-error" role="alert">
                <strong>Periksa kembali data pengajuan:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form class="application-form" action="{{ route('anggota.pinjaman.store') }}" method="POST">
            @csrf

            <div class="form-grid">
                <div class="form-group">
                    <label for="jumlah_pinjaman">Jumlah Pinjaman (Rp)</label>
                    <input
                        id="jumlah_pinjaman"
                        type="number"
                        name="jumlah_pinjaman"
                        min="500000"
                        max="500000000"
                        step="1"
                        value="{{ old('jumlah_pinjaman') }}"
                        placeholder="Contoh: 5000000"
                        required
                    >
                    <small class="form-help">Minimal Rp500.000 dan maksimal Rp500.000.000.</small>
                </div>

                <div class="form-group">
                    <label for="tenor_bulan">Tenor Pinjaman</label>
                    <select id="tenor_bulan" name="tenor_bulan" required>
                        <option value="">Pilih tenor</option>
                        @foreach ([3, 6, 9, 12, 18, 24, 36, 48, 60] as $tenor)
                            <option value="{{ $tenor }}" {{ (string) old('tenor_bulan') === (string) $tenor ? 'selected' : '' }}>
                                {{ $tenor }} bulan
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="bunga_persen">Bunga Pinjaman (%)</label>
                    <input
                        id="bunga_persen"
                        type="number"
                        name="bunga_persen"
                        min="0"
                        max="30"
                        step="0.01"
                        value="{{ old('bunga_persen', 0) }}"
                        required
                    >
                    <small class="form-help">Sementara mengikuti nilai yang divalidasi sistem. Pastikan kebijakan bunga koperasi sebelum digunakan.</small>
                </div>

                <div class="form-group">
                    <label for="tujuan">Tujuan Pinjaman</label>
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

            <button type="submit" class="btn-ajukan">
                Kirim Pengajuan Pinjaman
            </button>
        </form>
    </section>

    {{-- STATUS PENGAJUAN --}}
    <section class="loan-section">

        <h3>Status Pengajuan Pinjaman</h3>

        <p class="section-description">
            Pantau proses pengajuan dan keputusan Admin KSU Sendang Artha.
        </p>

        @if ($pinjaman->isEmpty())

            <p class="empty">
                Belum ada pengajuan pinjaman. Silakan hubungi pihak koperasi
                untuk informasi pengajuan pinjaman.
            </p>

        @else

            @foreach ($pinjaman as $item)

                <div class="status-card">

                    {{-- IDENTITAS DAN STATUS --}}
                    <div class="status-header">

                        <strong>{{ $item->kode_pinjaman }}</strong>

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
                            <strong>{{ $item->tenor_bulan }} bulan</strong>
                        </div>

                        <div>
                            <span>Tujuan Pinjaman</span>
                            <strong>{{ $item->tujuan }}</strong>
                        </div>

                        <div>
                            <span>Angsuran Per Bulan</span>
                            <strong>
                                Rp {{ number_format($item->angsuranBulanan(), 0, ',', '.') }}
                            </strong>
                        </div>

                        <div>
                            <span>Tanggal Pengajuan</span>
                            <strong>
                                {{ $item->created_at->translatedFormat('d M Y') }}
                            </strong>
                        </div>

                        <div>
                            <span>Tanggal Mulai Pinjaman</span>
                            <strong>
                                {{ $item->tanggal_mulai
                                    ? $item->tanggal_mulai->translatedFormat('d M Y')
                                    : 'Belum ditentukan' }}
                            </strong>
                        </div>

                    </div>

                    {{-- KEPUTUSAN ADMIN --}}
                    @if ($item->status === 'menunggu')

                        <div class="decision-note">
                            <strong>Pengajuan sedang diproses.</strong>
                            <p>
                                Pengajuan pinjaman Anda sedang menunggu pemeriksaan
                                dan keputusan dari Admin. Silakan menunggu informasi
                                selanjutnya.
                            </p>
                        </div>

                    @elseif ($item->status === 'ditolak')

                        <div class="decision-note rejected">
                            <strong>Pengajuan belum dapat disetujui.</strong>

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

                    @elseif ($item->sudahDisetujui())

                        <div class="decision-note approved">
                            <strong>Pengajuan pinjaman telah disetujui.</strong>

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
                    @if ($item->sudahDisetujui())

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

                                                <td>{{ $a->angsuran_ke }}</td>

                                                <td>
                                                    {{ $a->jatuh_tempo->translatedFormat('d M Y') }}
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

                                                    @elseif ($a->telat())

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

    {{-- RIWAYAT PINJAMAN --}}
    <section class="loan-section">

        <h3>Ringkasan Riwayat Pinjaman</h3>

        @if ($pinjaman->isEmpty())

            <p class="empty">Belum ada data pinjaman.</p>

        @else

            <div class="table-wrap">

                <table>

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Kode Pinjaman</th>
                            <th>Jumlah Pinjaman</th>
                            <th>Tenor</th>
                            <th>Angsuran Bulanan</th>
                            <th>Sisa Pinjaman</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach ($pinjaman as $index => $item)

                            <tr>

                                <td>{{ $index + 1 }}</td>

                                <td>{{ $item->kode_pinjaman }}</td>

                                <td>
                                    Rp {{ number_format($item->jumlah_pinjaman, 0, ',', '.') }}
                                </td>

                                <td>{{ $item->tenor_bulan }} bulan</td>

                                <td>
                                    Rp {{ number_format($item->angsuranBulanan(), 0, ',', '.') }}
                                </td>

                                <td>
                                    Rp {{ number_format($item->sisaPinjaman(), 0, ',', '.') }}
                                </td>

                                <td>
                                    @if ($item->status === 'menunggu')
                                        <span class="status-badge status-menunggu">Menunggu</span>
                                    @elseif ($item->status === 'berjalan')
                                        <span class="status-badge status-disetujui">Berjalan</span>
                                    @elseif ($item->status === 'ditolak')
                                        <span class="status-badge status-ditolak">Ditolak</span>
                                    @elseif ($item->status === 'lunas')
                                        <span class="status-badge status-lunas">Lunas</span>
                                    @else
                                        <span class="status-badge status-bermasalah">Gagal</span>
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

</body>
</html>

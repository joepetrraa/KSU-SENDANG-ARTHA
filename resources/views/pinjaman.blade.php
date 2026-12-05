@extends('layouts.app')

@section('judul', 'Pinjaman')

@section('isi')

@php
    $bungaTetap = \App\Models\Pinjaman::BUNGA_TETAP;
    $tenorMinimal = 1;
    $tenorMaksimal = 36;
    $pinjamanMinimal = 500000;
    $pinjamanMaksimal = 500000000;
@endphp

<style>

    /* SIMULASI PINJAMAN ADMIN */

    .simulasi-admin {
        grid-column: 1 / -1;
        background: #f8fafc;
        border: 1px solid #dbe3ed;
        border-radius: 12px;
        padding: 22px;
        margin: 12px 0;
    }

    .simulasi-admin h3 {
        margin: 0 0 8px;
        color: #17243a;
        font-size: 18px;
    }

    .simulasi-admin__deskripsi {
        color: #64748b;
        font-size: 13px;
        line-height: 1.6;
        margin-bottom: 20px;
    }

    .simulasi-admin__grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
    }

    .simulasi-admin__item {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 15px;
    }

    .simulasi-admin__item span {
        display: block;
        font-size: 12px;
        color: #64748b;
        margin-bottom: 8px;
    }

    .simulasi-admin__item strong {
        color: #17243a;
        font-size: 17px;
        overflow-wrap: anywhere;
    }

    .simulasi-admin__total {
        background: #17243a;
        color: #ffffff;
        border-radius: 10px;
        padding: 20px;
        margin-top: 16px;
    }

    .simulasi-admin__total span {
        display: block;
        color: #cbd5e1;
        font-size: 13px;
        margin-bottom: 8px;
    }

    .simulasi-admin__total strong {
        display: block;
        font-size: 28px;
        overflow-wrap: anywhere;
    }

    .simulasi-admin__total small {
        display: block;
        margin-top: 8px;
        color: #cbd5e1;
        font-size: 12px;
    }

    .simulasi-admin__catatan {
        color: #64748b;
        font-size: 12px;
        line-height: 1.6;
        margin: 14px 0 0;
    }

    .bunga-admin-tetap {
        background: #f0fdf4 !important;
        border-color: #bbf7d0 !important;
        color: #166534 !important;
        font-weight: bold !important;
        cursor: default;
    }

    .info-persetujuan {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 12px;
        font-size: 12px;
        line-height: 1.7;
        color: #334155;
    }

    .info-persetujuan strong {
        color: #17243a;
    }

    .aksi-pinjaman {
        display: flex;
        flex-direction: column;
        gap: 10px;
        min-width: 190px;
    }

    .form-persetujuan {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .form-penolakan {
        margin-top: 10px;
    }

    .form-penolakan textarea {
        width: 100%;
        resize: vertical;
    }

    .tombol:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }

    .tabel-pinjaman-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .tabel-pinjaman-admin {
        min-width: 1350px;
        width: 100%;
    }

    .bunga-lama {
        color: #64748b;
        font-size: 11px;
    }

    .bunga-baru {
        color: #166534;
        font-size: 11px;
    }

    @media (max-width: 900px) {

        .simulasi-admin__grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

    }

    @media (max-width: 600px) {

        .simulasi-admin__grid {
            grid-template-columns: 1fr;
        }

        .simulasi-admin {
            padding: 16px;
        }

        .simulasi-admin__total strong {
            font-size: 23px;
        }

    }

</style>

{{-- HEADER DAN FILTER --}}

<section class="pembuka reveal">

    <div>

        <p class="alineja">
            Buku pinjaman
        </p>

        <h1 class="judul-besar">
            Seluruh pinjaman.
        </h1>

        <p class="catatan">
            Pengajuan pinjaman baru menggunakan bunga flat tetap
            {{ $bungaTetap }}% per bulan.
        </p>

    </div>

    <nav class="saring">

        @foreach ([
            '' => 'Semua',
            'menunggu' => 'Menunggu',
            'berjalan' => 'Berjalan',
            'ditolak' => 'Ditolak',
            'lunas' => 'Lunas',
            'gagal' => 'Gagal',
        ] as $k => $label)

            <a
                href="{{ route('pinjaman.index', array_filter(['status' => $k])) }}"
                class="saring__tautan {{ ($status ?? '') === $k ? 'aktif' : '' }}"
            >

                {{ $label }}

            </a>

        @endforeach

    </nav>

</section>

{{-- PESAN BERHASIL --}}

@if (session('success'))

    <section class="reveal">

        <div class="panel-hasil">

            <p>
                {{ session('success') }}
            </p>

        </div>

    </section>

@endif

{{-- PESAN ERROR --}}

@if (session('error'))

    <section class="reveal">

        <div class="panel-hasil">

            <p class="merah">
                {{ session('error') }}
            </p>

        </div>

    </section>

@endif

{{-- PESAN VALIDASI --}}

@if ($errors->any())

    <section class="reveal">

        <div class="panel-hasil">

            <div>

                <strong>
                    Periksa kembali data yang dimasukkan:
                </strong>

                @foreach ($errors->all() as $error)

                    <p class="merah">
                        {{ $error }}
                    </p>

                @endforeach

            </div>

        </div>

    </section>

@endif

{{-- HASIL SKORING RISIKO --}}

@if (!empty($skor))

    @php

        $s = $skor['hasil'];
        $pinjamanSkor = $skor['pinjaman'];

    @endphp

    <section class="panel-hasil reveal tampak">

        <div>

            <p class="alineja">
                Hasil skoring pengajuan
            </p>

            <p class="panel-hasil__judul">

                {{ $pinjamanSkor->kode_pinjaman }}

                —

                {{ $pinjamanSkor->anggota->nama ?? '-' }}

            </p>

            <p class="catatan">

                {{ format_rp_penuh($pinjamanSkor->jumlah_pinjaman) }}

                · {{ $pinjamanSkor->tenor_bulan }} bulan

                · hasil skoring risiko

            </p>

        </div>

        <div class="panel-hasil__skor">

            <span class="pil {{ kelas_kategori($s['kategori']) }}">

                {{ $s['kategori'] }}

            </span>

            <span class="panel-hasil__peluang">

                {{ $s['persen'] !== null
                    ? number_format($s['persen'], 1, ',', '.') . '%'
                    : '—' }}

                <small>
                    probabilitas gagal bayar
                </small>

            </span>

        </div>

    </section>

@endif

{{-- FORM TAMBAH PINJAMAN ADMIN --}}

<section class="reveal">

    <details
        class="lipat"
        {{ old('anggota_id') ? 'open' : '' }}
    >

        <summary>

            Tambah pinjaman baru

            <span class="sub">
                — input oleh Admin
            </span>

        </summary>

        <form
            id="formPinjamanAdmin"
            method="POST"
            action="{{ route('pinjaman.store') }}"
            class="form-pinjaman"
        >

            @csrf

            {{-- PILIH ANGGOTA --}}

            <label>

                Anggota

                <select
                    class="lahan"
                    name="anggota_id"
                    required
                >

                    <option value="">
                        — pilih anggota —
                    </option>

                    @foreach ($anggota as $a)

                        <option
                            value="{{ $a->id }}"
                            {{ old('anggota_id') == $a->id ? 'selected' : '' }}
                        >

                            {{ $a->kode_anggota }}

                            ·

                            {{ $a->nama }}

                        </option>

                    @endforeach

                </select>

            </label>

            {{-- NOMINAL PINJAMAN --}}

            <label>

                Jumlah pinjaman (Rp)

                <input
                    id="jumlahPinjamanAdmin"
                    class="lahan"
                    type="number"
                    name="jumlah_pinjaman"
                    min="{{ $pinjamanMinimal }}"
                    max="{{ $pinjamanMaksimal }}"
                    step="1"
                    value="{{ old('jumlah_pinjaman', 5000000) }}"
                    required
                >

                <small class="sub">

                    Minimal Rp{{ number_format($pinjamanMinimal, 0, ',', '.') }}

                    dan maksimal Rp{{ number_format($pinjamanMaksimal, 0, ',', '.') }}.

                </small>

            </label>

            {{-- JANGKA WAKTU PINJAMAN --}}

            <label>

                Tenor pinjaman

                <select
                    id="tenorPinjamanAdmin"
                    class="lahan"
                    name="tenor_bulan"
                    required
                >

                    <option value="">
                        — pilih tenor —
                    </option>

                    @for ($tenor = $tenorMinimal; $tenor <= $tenorMaksimal; $tenor++)

                        <option
                            value="{{ $tenor }}"
                            {{ (string) old('tenor_bulan', 12) === (string) $tenor ? 'selected' : '' }}
                        >

                            {{ $tenor }} bulan

                        </option>

                    @endfor

                </select>

                <small class="sub">
                    Jangka waktu 1 sampai 36 bulan.
                </small>

            </label>

            {{-- BUNGA TETAP --}}

            <label>

                Suku bunga pinjaman

                <input
                    class="lahan bunga-admin-tetap"
                    type="text"
                    value="{{ $bungaTetap }}% per bulan"
                    readonly
                >

                <small class="sub">

                    Bunga flat ditetapkan oleh sistem
                    dan tidak dapat diubah.

                </small>

            </label>

            {{-- TUJUAN PINJAMAN --}}

            <label>

                Tujuan

                <input
                    class="lahan"
                    type="text"
                    name="tujuan"
                    maxlength="100"
                    value="{{ old('tujuan') }}"
                    placeholder="Modal usaha..."
                    required
                >

            </label>

            {{-- JAMINAN --}}

            <label class="kotak-centang">

                <input
                    type="checkbox"
                    name="jaminan"
                    value="1"
                    {{ old('jaminan') ? 'checked' : '' }}
                >

                Ada jaminan

            </label>

            {{-- SIMULASI ANGSURAN OTOMATIS --}}

            <div class="simulasi-admin" aria-live="polite">

                <h3>
                    Simulasi Angsuran Pinjaman
                </h3>

                <p class="simulasi-admin__deskripsi">

                    Perhitungan otomatis berdasarkan jumlah
                    pinjaman, jangka waktu, dan bunga flat
                    tetap {{ $bungaTetap }}% per bulan.

                </p>

                <div class="simulasi-admin__grid">

                    <div class="simulasi-admin__item">

                        <span>
                            Pokok Pinjaman
                        </span>

                        <strong id="adminSimulasiPokok">
                            Rp 0
                        </strong>

                    </div>

                    <div class="simulasi-admin__item">

                        <span>
                            Jangka Waktu
                        </span>

                        <strong id="adminSimulasiTenor">
                            0 bulan
                        </strong>

                    </div>

                    <div class="simulasi-admin__item">

                        <span>
                            Pokok Per Bulan
                        </span>

                        <strong id="adminSimulasiPokokBulanan">
                            Rp 0
                        </strong>

                    </div>

                    <div class="simulasi-admin__item">

                        <span>
                            Bunga Per Bulan
                        </span>

                        <strong id="adminSimulasiBungaBulanan">
                            Rp 0
                        </strong>

                    </div>

                    <div class="simulasi-admin__item">

                        <span>
                            Total Bunga
                        </span>

                        <strong id="adminSimulasiTotalBunga">
                            Rp 0
                        </strong>

                    </div>

                    <div class="simulasi-admin__item">

                        <span>
                            Total Kewajiban
                        </span>

                        <strong id="adminSimulasiTotalKewajiban">
                            Rp 0
                        </strong>

                    </div>

                </div>

                <div class="simulasi-admin__total">

                    <span>
                        Angsuran Bulanan
                    </span>

                    <strong id="adminSimulasiAngsuran">
                        Rp 0
                    </strong>

                    <small>
                        Angsuran reguler setiap bulan.
                    </small>

                </div>

                <div class="simulasi-admin__item" style="margin-top:14px;">

                    <span>
                        Angsuran Bulan Terakhir
                    </span>

                    <strong id="adminSimulasiAngsuranTerakhir">
                        Rp 0
                    </strong>

                </div>

                <p class="simulasi-admin__catatan">

                    Bunga dihitung dari pokok pinjaman awal.

                    Angsuran terakhir disesuaikan dengan
                    pembulatan agar jumlah seluruh angsuran
                    sama dengan total kewajiban.

                    Perhitungan belum termasuk biaya administrasi.

                    Pinjaman yang disimpan akan berstatus menunggu
                    sampai disetujui oleh Admin.

                </p>

            </div>

            {{-- TOMBOL SIMPAN --}}

            <div class="form-pinjaman__aksi">

                <button
                    id="btnSimpanPinjamanAdmin"
                    class="tombol"
                    type="submit"
                >

                    Simpan Pengajuan Pinjaman

                </button>

            </div>

        </form>

    </details>

</section>

{{-- DAFTAR PINJAMAN --}}

<section class="reveal">

    <div class="tabel-pinjaman-wrap">

        <table class="ledger tabel-pinjaman-admin">

            <thead>

                <tr>

                    <th>Kode</th>

                    <th>Anggota</th>

                    <th>Plafon</th>

                    <th>Tenor</th>

                    <th>Bunga</th>

                    <th>Angsuran Bulanan</th>

                    <th>Total Kewajiban</th>

                    <th>Mulai</th>

                    <th>Tunggakan</th>

                    <th>Status</th>

                    <th>Keputusan Admin</th>

                </tr>

            </thead>

            <tbody>

                @forelse ($daftar as $p)

                    @php

                        $kelasStatus = match ($p->status) {

                            'menunggu' => 'pil--netral',

                            'berjalan' => 'pil--aman',

                            'ditolak', 'gagal' => 'pil--berisiko',

                            'lunas' => 'pil--aman',

                            default => 'pil--netral',

                        };

                        $nilaiTunggakan = $p->sudahDisetujui()
                            ? $p->tunggakan()
                            : 0;

                        $metodeBulanan = $p->menggunakanBungaBulanan();

                        $persenBunga = $p->persentaseBunga();

                        $totalBunga = $p->totalBunga();

                        $totalKewajiban = $p->totalKewajiban();

                        $angsuranBulanan = $p->angsuranBulanan();

                        $totalTagihanBulat = (int) round($totalKewajiban);

                        $tenorAktual = (int) $p->tenor_bulan;

                        $angsuranReguler = $tenorAktual > 0
                            ? intdiv($totalTagihanBulat, $tenorAktual)
                            : 0;

                        $angsuranTerakhir = $tenorAktual > 0
                            ? $totalTagihanBulat - ($angsuranReguler * ($tenorAktual - 1))
                            : 0;

                    @endphp

                    <tr>

                        {{-- KODE PINJAMAN --}}

                        <td class="angka-tabel">

                            {{ $p->kode_pinjaman }}

                        </td>

                        {{-- DATA ANGGOTA --}}

                        <td>

                            <strong>

                                {{ $p->anggota->nama ?? 'Anggota tidak ditemukan' }}

                            </strong>

                            <br>

                            <span class="sub">

                                {{ $p->tujuan ?? '-' }}

                            </span>

                            <br>

                            <span class="sub">

                                {{ $p->jaminan ? 'Ada jaminan' : 'Tanpa jaminan' }}

                            </span>

                        </td>

                        {{-- JUMLAH PINJAMAN --}}

                        <td class="angka-tabel">

                            {{ format_rp_penuh($p->jumlah_pinjaman) }}

                        </td>

                        {{-- TENOR --}}

                        <td class="angka-tabel">

                            {{ $p->tenor_bulan }} bln

                        </td>

                        {{-- BUNGA PINJAMAN --}}

                        <td class="angka-tabel">

                            <strong>

                                {{ number_format($persenBunga, 2, ',', '.') }}%

                            </strong>

                            <br>

                            @if ($metodeBulanan)

                                <span class="bunga-baru">

                                    Flat per bulan

                                </span>

                            @else

                                <span class="bunga-lama">

                                    Flat total (lama)

                                </span>

                            @endif

                        </td>

                        {{-- ANGSURAN BULANAN --}}

                        <td class="angka-tabel">

                            @if ($p->sudahDisetujui() && $p->angsuran->isNotEmpty())

                                {{ format_rp_penuh($p->angsuran->sortBy('angsuran_ke')->first()->jumlah_tagihan) }}

                                <br>

                                <span class="sub">
                                    Tagihan pertama
                                </span>

                            @elseif ($p->status === 'menunggu')

                                {{ format_rp_penuh($angsuranReguler) }}

                                <br>

                                <span class="sub">
                                    Estimasi
                                </span>

                            @else

                                {{ format_rp_penuh(round($angsuranBulanan)) }}

                            @endif

                        </td>

                        {{-- TOTAL KEWAJIBAN --}}

                        <td class="angka-tabel">

                            <strong>

                                {{ format_rp_penuh(round($totalKewajiban)) }}

                            </strong>

                            <br>

                            <span class="sub">

                                Bunga:

                                {{ format_rp_penuh(round($totalBunga)) }}

                            </span>

                        </td>

                        {{-- TANGGAL MULAI --}}

                        <td class="angka-tabel">

                            @if ($p->tanggal_mulai)

                                {{ \Illuminate\Support\Carbon::parse($p->tanggal_mulai)->translatedFormat('d M Y') }}

                            @else

                                <span class="sub">

                                    Belum dimulai

                                </span>

                            @endif

                        </td>

                        {{-- TUNGGAKAN --}}

                        <td class="angka-tabel {{ $nilaiTunggakan > 0 ? 'merah' : '' }}">

                            {{ $nilaiTunggakan > 0
                                ? format_rp_penuh($nilaiTunggakan)
                                : '—' }}

                        </td>

                        {{-- STATUS PINJAMAN --}}

                        <td>

                            <span class="pil {{ $kelasStatus }}">

                                {{ ucfirst($p->status) }}

                            </span>

                        </td>

                        {{-- KEPUTUSAN ADMIN --}}

                        <td>

                            @if ($p->status === 'menunggu')

                                <div class="aksi-pinjaman">

                                    {{-- INFORMASI SEBELUM PERSETUJUAN --}}

                                    <div class="info-persetujuan">

                                        <strong>
                                            Rincian Pengajuan
                                        </strong>

                                        <br>

                                        Bunga:

                                        <strong>

                                            {{ number_format($persenBunga, 2, ',', '.') }}%

                                            {{ $metodeBulanan ? '/ bulan' : 'total' }}

                                        </strong>

                                        <br>

                                        Angsuran reguler:

                                        <strong>

                                            {{ format_rp_penuh($angsuranReguler) }}

                                        </strong>

                                        <br>

                                        Angsuran terakhir:

                                        <strong>

                                            {{ format_rp_penuh($angsuranTerakhir) }}

                                        </strong>

                                        <br>

                                        Total:

                                        <strong>

                                            {{ format_rp_penuh($totalTagihanBulat) }}

                                        </strong>

                                    </div>

                                    {{-- FORM PERSETUJUAN --}}

                                    <form
                                        method="POST"
                                        action="{{ route('pinjaman.setujui', $p->id) }}"
                                        class="form-persetujuan"
                                        onsubmit="return confirm('Apakah Anda yakin ingin menyetujui pengajuan ini? Jadwal angsuran akan dibuat otomatis oleh sistem.')"
                                    >

                                        @csrf

                                        <button
                                            type="submit"
                                            class="tombol"
                                        >

                                            Setujui Pengajuan

                                        </button>

                                    </form>

                                    {{-- FORM PENOLAKAN --}}

                                    <details>

                                        <summary class="saring__tautan">

                                            Tolak pengajuan

                                        </summary>

                                        <form
                                            method="POST"
                                            action="{{ route('pinjaman.tolak', $p->id) }}"
                                            class="form-penolakan"
                                            onsubmit="return confirm('Yakin menolak pengajuan ini?')"
                                        >

                                            @csrf

                                            <label>

                                                Alasan penolakan

                                                <textarea
                                                    class="lahan"
                                                    name="catatan_admin"
                                                    rows="3"
                                                    maxlength="1000"
                                                    placeholder="Tuliskan alasan penolakan..."
                                                    required
                                                ></textarea>

                                            </label>

                                            <button
                                                type="submit"
                                                class="tombol"
                                                style="margin-top:8px;"
                                            >

                                                Konfirmasi Penolakan

                                            </button>

                                        </form>

                                    </details>

                                </div>

                            @else

                                <span class="sub">

                                    @if ($p->tanggal_keputusan)

                                        {{ \Illuminate\Support\Carbon::parse($p->tanggal_keputusan)->translatedFormat('d M Y') }}

                                    @else

                                        Belum ada keputusan

                                    @endif

                                </span>

                                @if ($p->catatan_admin)

                                    <br>

                                    <span class="sub">

                                        {{ $p->catatan_admin }}

                                    </span>

                                @endif

                            @endif

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td
                            colspan="11"
                            style="text-align:center; padding:24px;"
                        >

                            Belum ada data pinjaman.

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    {{-- PAGINATION --}}

    <div class="halaman-tautan">

        {{ $daftar->appends(request()->query())->links('pagination::simple-default') }}

    </div>

</section>

{{-- JAVASCRIPT SIMULASI PINJAMAN ADMIN --}}

<script>

    document.addEventListener('DOMContentLoaded', function () {

        const inputPinjaman =
            document.getElementById('jumlahPinjamanAdmin');

        const inputTenor =
            document.getElementById('tenorPinjamanAdmin');

        const formPinjaman =
            document.getElementById('formPinjamanAdmin');

        const btnSimpan =
            document.getElementById('btnSimpanPinjamanAdmin');

        if (!inputPinjaman || !inputTenor || !formPinjaman || !btnSimpan) {

            return;

        }

        // Ketentuan pinjaman.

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

        // Format Rupiah.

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

            const elemen = document.getElementById(id);

            if (elemen) {

                elemen.textContent = nilai;

            }

        }

        // Reset simulasi.

        function resetSimulasi() {

            tampilkan(
                'adminSimulasiPokok',
                'Rp 0'
            );

            tampilkan(
                'adminSimulasiTenor',
                '0 bulan'
            );

            tampilkan(
                'adminSimulasiPokokBulanan',
                'Rp 0'
            );

            tampilkan(
                'adminSimulasiBungaBulanan',
                'Rp 0'
            );

            tampilkan(
                'adminSimulasiTotalBunga',
                'Rp 0'
            );

            tampilkan(
                'adminSimulasiTotalKewajiban',
                'Rp 0'
            );

            tampilkan(
                'adminSimulasiAngsuran',
                'Rp 0'
            );

            tampilkan(
                'adminSimulasiAngsuranTerakhir',
                'Rp 0'
            );

        }

        // Perhitungan bunga flat per bulan.

        function hitungSimulasi() {

            const pokok =
                Number(inputPinjaman.value);

            const tenor =
                Number(inputTenor.value);

            // Validasi nominal.

            const nominalValid =
                Number.isInteger(pokok) &&
                pokok >= pinjamanMinimal &&
                pokok <= pinjamanMaksimal;

            // Validasi tenor.

            const tenorValid =
                Number.isInteger(tenor) &&
                tenor >= tenorMinimal &&
                tenor <= tenorMaksimal;

            if (!nominalValid || !tenorValid) {

                resetSimulasi();

                btnSimpan.disabled = true;

                return false;

            }

            // RUMUS 1:
            // Pokok bulanan = pokok / tenor.

            const pokokBulanan =
                pokok / tenor;

            // RUMUS 2:
            // Bunga bulanan = pokok x 2%.

            const bungaBulanan =
                pokok * bungaTetap;

            // RUMUS 3:
            // Total bunga = bunga bulanan x tenor.

            const totalBunga =
                bungaBulanan * tenor;

            // RUMUS 4:
            // Total kewajiban = pokok + total bunga.

            const totalKewajiban =
                Math.round(pokok + totalBunga);

            // RUMUS 5:
            // Angsuran reguler dibulatkan ke bawah.

            const angsuranBulanan =
                Math.floor(totalKewajiban / tenor);

            // RUMUS 6:
            // Angsuran terakhir menampung sisa pembulatan.

            const angsuranTerakhir =
                totalKewajiban -
                (angsuranBulanan * (tenor - 1));

            // Menampilkan pokok pinjaman.

            tampilkan(
                'adminSimulasiPokok',
                formatRupiah(pokok)
            );

            // Menampilkan tenor.

            tampilkan(
                'adminSimulasiTenor',
                tenor + ' bulan'
            );

            // Menampilkan pokok bulanan.

            tampilkan(
                'adminSimulasiPokokBulanan',
                formatRupiah(pokokBulanan)
            );

            // Menampilkan bunga bulanan.

            tampilkan(
                'adminSimulasiBungaBulanan',
                formatRupiah(bungaBulanan)
            );

            // Menampilkan total bunga.

            tampilkan(
                'adminSimulasiTotalBunga',
                formatRupiah(totalBunga)
            );

            // Menampilkan total kewajiban.

            tampilkan(
                'adminSimulasiTotalKewajiban',
                formatRupiah(totalKewajiban)
            );

            // Menampilkan angsuran reguler.

            tampilkan(
                'adminSimulasiAngsuran',
                formatRupiah(angsuranBulanan)
            );

            // Menampilkan angsuran terakhir.

            tampilkan(
                'adminSimulasiAngsuranTerakhir',
                formatRupiah(angsuranTerakhir)
            );

            btnSimpan.disabled = sedangMengirim;

            return true;

        }

        // Hitung ulang saat nominal berubah.

        inputPinjaman.addEventListener(
            'input',
            hitungSimulasi
        );

        // Hitung ulang saat tenor berubah.

        inputTenor.addEventListener(
            'change',
            hitungSimulasi
        );

        // Mencegah pengiriman form berulang.

        formPinjaman.addEventListener(
            'submit',
            function (event) {

                if (sedangMengirim) {

                    event.preventDefault();

                    return;

                }

                if (
                    !hitungSimulasi() ||
                    !formPinjaman.checkValidity()
                ) {

                    event.preventDefault();

                    formPinjaman.reportValidity();

                    return;

                }

                sedangMengirim = true;

                btnSimpan.disabled = true;

                btnSimpan.textContent =
                    'Menyimpan pengajuan...';

            }
        );

        // Mengaktifkan tombol kembali saat halaman dibuka ulang.

        window.addEventListener(
            'pageshow',
            function () {

                sedangMengirim = false;

                btnSimpan.textContent =
                    'Simpan Pengajuan Pinjaman';

                hitungSimulasi();

            }
        );

        // Jalankan simulasi ketika halaman pertama dibuka.

        hitungSimulasi();

    });

</script>

@endsection
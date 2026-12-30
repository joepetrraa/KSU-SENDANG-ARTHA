@extends('layouts.app')

@section('judul', 'Pinjaman')

@section('isi')

@php
    $jenisPokokBunga = \App\Models\Pinjaman::JENIS_POKOK_BUNGA;
    $jenisSemester = \App\Models\Pinjaman::JENIS_SEMESTER;

    $bungaPokokBunga = \App\Models\Pinjaman::BUNGA_POKOK_BUNGA;
    $bungaSemester = \App\Models\Pinjaman::BUNGA_SEMESTER;

    $tenorMinPokokBunga = \App\Models\Pinjaman::TENOR_MIN_POKOK_BUNGA;
    $tenorMaxPokokBunga = \App\Models\Pinjaman::TENOR_MAX_POKOK_BUNGA;

    $tenorMinSemester = \App\Models\Pinjaman::TENOR_MIN_SEMESTER;
    $tenorMaxSemester = \App\Models\Pinjaman::TENOR_MAX_SEMESTER;

    $pinjamanMinimal = 500000;
    $pinjamanMaksimal = 500000000;

    $oldJenis = old('jenis_pinjaman', $jenisPokokBunga);
    $bungaAwalLabel = $oldJenis === $jenisSemester
        ? rtrim(rtrim(number_format($bungaSemester, 2, ',', '.'), '0'), ',') . '% per bulan'
        : rtrim(rtrim(number_format($bungaPokokBunga, 2, ',', '.'), '0'), ',') . '% per bulan';

    $daftarStatus = [
        '' => 'Semua',
        'menunggu' => 'Menunggu',
        'berjalan' => 'Berjalan',
        'ditolak' => 'Ditolak',
        'lunas' => 'Lunas',
        'gagal' => 'Gagal',
    ];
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
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
    }

    .simulasi-admin__item {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 15px;
    }

    .simulasi-admin__item--highlight {
        background: #f0fdf4;
        border-color: #bbf7d0;
    }

    .simulasi-admin__item--highlight strong {
        color: #166534 !important;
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

    .badge-produk {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 600;
        margin-top: 4px;
    }

    .badge-produk--pokok {
        background: #eff6ff;
        color: #1e40af;
        border: 1px solid #bfdbfe;
    }

    .badge-produk--semester {
        background: #fef3c7;
        color: #92400e;
        border: 1px solid #fde68a;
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
        min-width: 205px;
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
        min-width: 1420px;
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

    @media (max-width: 1024px) {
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
        <p class="alineja">Buku pinjaman</p>
        <h1 class="judul-besar">Seluruh pinjaman.</h1>
        <p class="catatan">
            Tersedia 2 produk pinjaman USP Sendang Artha:
            <strong>Kredit Pokok Bunga</strong> (1,6%/bulan, 1–36 bulan) dan
            <strong>Kredit Semester</strong> (2%/bulan, 2–6 bulan, pokok di akhir).
        </p>
    </div>

    <nav class="saring">
        @foreach ($daftarStatus as $k => $label)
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
            <p>{{ session('success') }}</p>
        </div>
    </section>
@endif

{{-- PESAN ERROR --}}
@if (session('error'))
    <section class="reveal">
        <div class="panel-hasil">
            <p class="merah">{{ session('error') }}</p>
        </div>
    </section>
@endif

{{-- PESAN VALIDASI --}}
@if ($errors->any())
    <section class="reveal">
        <div class="panel-hasil">
            <div>
                <strong>Periksa kembali data yang dimasukkan:</strong>
                @foreach ($errors->all() as $error)
                    <p class="merah">{{ $error }}</p>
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
            <p class="alineja">Hasil skoring pengajuan</p>
            <p class="panel-hasil__judul">
                {{ $pinjamanSkor->kode_pinjaman }} — {{ $pinjamanSkor->anggota->nama ?? '-' }}
            </p>
            <p class="catatan">
                {{ format_rp_penuh($pinjamanSkor->jumlah_pinjaman) }}
                · {{ $pinjamanSkor->tenor_bulan }} bulan
                · {{ $pinjamanSkor->labelJenis() }}
                · hasil skoring risiko
            </p>
        </div>

        <div class="panel-hasil__skor">
            <span class="pil {{ kelas_kategori($s['kategori']) }}">
                {{ $s['kategori'] }}
            </span>
            <span class="panel-hasil__peluang">
                {{ $s['persen'] !== null ? number_format($s['persen'], 1, ',', '.') . '%' : '—' }}
                <small>probabilitas gagal bayar</small>
            </span>
        </div>
    </section>
@endif

{{-- FORM TAMBAH PINJAMAN ADMIN --}}
<section class="reveal">
    <details class="lipat" {{ old('anggota_id') || old('jenis_pinjaman') || $errors->any() ? 'open' : '' }}>
        <summary>
            Tambah pinjaman baru
            <span class="sub">— input oleh Admin</span>
        </summary>

        <form
            id="formPinjamanAdmin"
            method="POST"
            action="{{ route('pinjaman.store') }}"
            class="form-pinjaman"
        >
            @csrf

            {{-- PRODUK PINJAMAN --}}
            <label>
                Produk pinjaman
                <select id="jenisPinjamanAdmin" class="lahan" name="jenis_pinjaman" required>
                    <option value="{{ $jenisPokokBunga }}" {{ $oldJenis === $jenisPokokBunga ? 'selected' : '' }}>
                        Kredit Pokok Bunga (1,6% / bln · 1–36 bln)
                    </option>
                    <option value="{{ $jenisSemester }}" {{ $oldJenis === $jenisSemester ? 'selected' : '' }}>
                        Kredit Semester (2% / bln · 2–6 bln)
                    </option>
                </select>
                <small id="infoJenisPinjaman" class="sub">
                    Angsuran pokok + bunga setiap bulan.
                </small>
            </label>

            {{-- PILIH ANGGOTA --}}
            <label>
                Anggota
                <select class="lahan" name="anggota_id" required>
                    <option value="">— pilih anggota —</option>
                    @foreach ($anggota as $a)
                        <option value="{{ $a->id }}" {{ old('anggota_id') == $a->id ? 'selected' : '' }}>
                            {{ $a->kode_anggota }} · {{ $a->nama }}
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
                    data-old-tenor="{{ old('tenor_bulan', '') }}"
                    required
                >
                    <option value="">— pilih tenor —</option>
                    @for ($tenor = $tenorMinPokokBunga; $tenor <= $tenorMaxPokokBunga; $tenor++)
                        <option
                            value="{{ $tenor }}"
                            {{ (string) old('tenor_bulan', 12) === (string) $tenor ? 'selected' : '' }}
                        >
                            {{ $tenor }} bulan
                        </option>
                    @endfor
                </select>
                <small id="infoTenorAdmin" class="sub">
                    Jangka waktu 1 sampai 36 bulan.
                </small>
            </label>

            {{-- SUKU BUNGA (OTOMATIS SESUAI PRODUK) --}}
            <label>
                Suku bunga pinjaman
                <input
                    id="inputBungaDisplay"
                    class="lahan bunga-admin-tetap"
                    type="text"
                    value="{{ $bungaAwalLabel }}"
                    readonly
                >
                <small class="sub">
                    Bunga flat ditetapkan oleh sistem sesuai produk pinjaman.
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
                <h3>Simulasi Angsuran Pinjaman</h3>
                <p id="adminSimulasiDeskripsi" class="simulasi-admin__deskripsi">
                    Perhitungan otomatis berdasarkan produk pinjaman, jumlah pinjaman, dan jangka waktu sesuai ketentuan USP Sendang Artha.
                </p>

                <div class="simulasi-admin__grid">
                    <div class="simulasi-admin__item">
                        <span>Pokok Pinjaman</span>
                        <strong id="adminSimulasiPokok">Rp 0</strong>
                    </div>
                    <div class="simulasi-admin__item">
                        <span>Jangka Waktu</span>
                        <strong id="adminSimulasiTenor">0 bulan</strong>
                    </div>
                    <div class="simulasi-admin__item">
                        <span>Pokok Per Bulan</span>
                        <strong id="adminSimulasiPokokBulanan">Rp 0</strong>
                    </div>
                    <div class="simulasi-admin__item">
                        <span>Bunga Per Bulan</span>
                        <strong id="adminSimulasiBungaBulanan">Rp 0</strong>
                    </div>
                    <div class="simulasi-admin__item">
                        <span>Total Bunga</span>
                        <strong id="adminSimulasiTotalBunga">Rp 0</strong>
                    </div>
                    <div class="simulasi-admin__item">
                        <span>Total Kewajiban</span>
                        <strong id="adminSimulasiTotalKewajiban">Rp 0</strong>
                    </div>
                    <div class="simulasi-admin__item">
                        <span>Biaya Admin / Provisi (<span id="adminPersenProvisi">0%</span>)</span>
                        <strong id="adminSimulasiProvisi">Rp 0</strong>
                    </div>
                    <div class="simulasi-admin__item simulasi-admin__item--highlight">
                        <span>Dana Bersih Diterima</span>
                        <strong id="adminSimulasiDanaDiterima">Rp 0</strong>
                    </div>
                </div>

                <div class="simulasi-admin__total">
                    <span id="labelAngsuranUtama">Angsuran Bulanan (Pokok + Bunga)</span>
                    <strong id="adminSimulasiAngsuran">Rp 0</strong>
                    <small id="subAngsuranUtama">Angsuran reguler setiap bulan.</small>
                </div>

                <div class="simulasi-admin__item" style="margin-top:14px;">
                    <span id="labelAngsuranTerakhir">Angsuran Bulan Terakhir</span>
                    <strong id="adminSimulasiAngsuranTerakhir">Rp 0</strong>
                </div>

                <p class="simulasi-admin__catatan">
                    <strong>Ketentuan Admin / Provisi:</strong>
                    Kredit Pokok Bunga (1 bln = 1%, 2–6 bln = 2%, 7–36 bln = 3%) ·
                    Kredit Semester (2–3 bln = 3%, 4–6 bln = 5%).
                    Biaya admin/provisi dipotong dari dana pencairan pinjaman.
                    Pinjaman yang disimpan akan berstatus menunggu sampai disetujui oleh Admin.
                </p>
            </div>

            {{-- TOMBOL SIMPAN --}}
            <div class="form-pinjaman__aksi">
                <button id="btnSimpanPinjamanAdmin" class="tombol" type="submit">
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

                        $nilaiTunggakan = $p->sudahDisetujui() ? $p->tunggakan() : 0;

                        $isPokokBunga = $p->adalahKreditPokokBunga();
                        $isSemester = $p->adalahKreditSemester();
                        $isProdukBaru = $isPokokBunga || $isSemester;

                        $metodeBulanan = $p->menggunakanBungaBulanan();
                        $persenBunga = $p->persentaseBunga();

                        $persenProvisi = $isProdukBaru ? $p->persentaseProvisi() : 0;
                        $biayaProvisi = $isProdukBaru ? $p->biayaProvisi() : 0;
                        $danaDiterima = $isProdukBaru ? $p->danaDiterima() : (float) $p->jumlah_pinjaman;
                        $persenProvisiLabel = rtrim(rtrim(number_format($persenProvisi, 2, ',', '.'), '0'), ',');

                        $totalBunga = $p->totalBunga();
                        $totalKewajiban = $p->totalKewajiban();
                        $angsuranBulanan = $p->angsuranBulanan();

                        $totalTagihanBulat = (int) round($totalKewajiban);
                        $tenorAktual = (int) $p->tenor_bulan;

                        if ($isSemester) {
                            $angsuranReguler = (int) round($p->bungaBulanan());
                            $angsuranTerakhir = (int) round($p->angsuranTerakhir());
                        } else {
                            $angsuranReguler = $tenorAktual > 0 ? intdiv($totalTagihanBulat, $tenorAktual) : 0;
                            $angsuranTerakhir = $tenorAktual > 0
                                ? $totalTagihanBulat - ($angsuranReguler * ($tenorAktual - 1))
                                : 0;
                        }
                    @endphp

                    <tr>
                        {{-- KODE PINJAMAN --}}
                        <td class="angka-tabel">{{ $p->kode_pinjaman }}</td>

                        {{-- DATA ANGGOTA --}}
                        <td>
                            <strong>{{ $p->anggota->nama ?? 'Anggota tidak ditemukan' }}</strong>
                            <br>
                            <span class="sub">{{ $p->tujuan ?? '-' }}</span>
                            <br>
                            <span class="sub">{{ $p->jaminan ? 'Ada jaminan' : 'Tanpa jaminan' }}</span>
                            @if ($isSemester)
                                <br>
                                <span class="badge-produk badge-produk--semester">Kredit Semester</span>
                            @elseif ($isPokokBunga)
                                <br>
                                <span class="badge-produk badge-produk--pokok">Kredit Pokok Bunga</span>
                            @endif
                        </td>

                        {{-- JUMLAH PINJAMAN --}}
                        <td class="angka-tabel">
                            {{ format_rp_penuh($p->jumlah_pinjaman) }}
                            @if ($isProdukBaru && $biayaProvisi > 0)
                                <br>
                                <span class="sub">Diterima: {{ format_rp_penuh(round($danaDiterima)) }}</span>
                            @endif
                        </td>

                        {{-- TENOR --}}
                        <td class="angka-tabel">{{ $p->tenor_bulan }} bln</td>

                        {{-- BUNGA PINJAMAN --}}
                        <td class="angka-tabel">
                            <strong>{{ number_format($persenBunga, 2, ',', '.') }}%</strong>
                            <br>
                            @if ($isSemester)
                                <span class="bunga-baru">Bunga/bln (pokok akhir)</span>
                            @elseif ($metodeBulanan)
                                <span class="bunga-baru">Flat per bulan</span>
                            @else
                                <span class="bunga-lama">Flat total (lama)</span>
                            @endif
                            @if ($isProdukBaru && $persenProvisi > 0)
                                <br>
                                <span class="sub">
                                    Provisi: {{ $persenProvisiLabel }}% ({{ format_rp_penuh(round($biayaProvisi)) }})
                                </span>
                            @endif
                        </td>

                        {{-- ANGSURAN BULANAN --}}
                        <td class="angka-tabel">
                            @if ($p->sudahDisetujui() && $p->angsuran->isNotEmpty())
                                {{ format_rp_penuh($p->angsuran->sortBy('angsuran_ke')->first()->jumlah_tagihan) }}
                                <br>
                                <span class="sub">Tagihan pertama</span>
                            @elseif ($p->status === 'menunggu')
                                {{ format_rp_penuh($angsuranReguler) }}
                                <br>
                                <span class="sub">{{ $isSemester ? 'Bunga saja' : 'Estimasi' }}</span>
                            @else
                                {{ format_rp_penuh(round($angsuranBulanan)) }}
                            @endif
                        </td>

                        {{-- TOTAL KEWAJIBAN --}}
                        <td class="angka-tabel">
                            <strong>{{ format_rp_penuh(round($totalKewajiban)) }}</strong>
                            <br>
                            <span class="sub">Bunga: {{ format_rp_penuh(round($totalBunga)) }}</span>
                        </td>

                        {{-- TANGGAL MULAI --}}
                        <td class="angka-tabel">
                            @if ($p->tanggal_mulai)
                                {{ \Illuminate\Support\Carbon::parse($p->tanggal_mulai)->translatedFormat('d M Y') }}
                            @else
                                <span class="sub">Belum dimulai</span>
                            @endif
                        </td>

                        {{-- TUNGGAKAN --}}
                        <td class="angka-tabel {{ $nilaiTunggakan > 0 ? 'merah' : '' }}">
                            {{ $nilaiTunggakan > 0 ? format_rp_penuh($nilaiTunggakan) : '—' }}
                        </td>

                        {{-- STATUS PINJAMAN --}}
                        <td>
                            <span class="pil {{ $kelasStatus }}">{{ ucfirst($p->status) }}</span>
                        </td>

                        {{-- KEPUTUSAN ADMIN --}}
                        <td>
                            @if ($p->status === 'menunggu')
                                <div class="aksi-pinjaman">
                                    <div class="info-persetujuan">
                                        <strong>Rincian Pengajuan</strong><br>
                                        Produk: <strong>{{ $p->labelJenis() }}</strong><br>
                                        Bunga:
                                        <strong>
                                            {{ number_format($persenBunga, 2, ',', '.') }}%
                                            {{ $metodeBulanan ? '/ bulan' : 'total' }}
                                        </strong><br>
                                        @if ($isProdukBaru && $persenProvisi > 0)
                                            Provisi ({{ $persenProvisiLabel }}%):
                                            <strong>{{ format_rp_penuh(round($biayaProvisi)) }}</strong><br>
                                            Dana diterima:
                                            <strong>{{ format_rp_penuh(round($danaDiterima)) }}</strong><br>
                                        @endif
                                        {{ $isSemester ? 'Bunga bulanan:' : 'Angsuran reguler:' }}
                                        <strong>{{ format_rp_penuh($angsuranReguler) }}</strong><br>
                                        {{ $isSemester ? 'Bulan ke-' . $tenorAktual . ' (pokok+bunga):' : 'Angsuran terakhir:' }}
                                        <strong>{{ format_rp_penuh($angsuranTerakhir) }}</strong><br>
                                        Total: <strong>{{ format_rp_penuh($totalTagihanBulat) }}</strong>
                                    </div>

                                    <form
                                        method="POST"
                                        action="{{ route('pinjaman.setujui', $p->id) }}"
                                        class="form-persetujuan"
                                        onsubmit="return confirm('Apakah Anda yakin ingin menyetujui pengajuan ini? Jadwal angsuran akan dibuat otomatis oleh sistem.')"
                                    >
                                        @csrf
                                        <button type="submit" class="tombol">Setujui Pengajuan</button>
                                    </form>

                                    <details>
                                        <summary class="saring__tautan">Tolak pengajuan</summary>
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
                                            <button type="submit" class="tombol" style="margin-top:8px;">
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
                                    <span class="sub">{{ $p->catatan_admin }}</span>
                                @endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" style="text-align:center; padding:24px;">
                            Belum ada data pinjaman.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="halaman-tautan">
        {{ $daftar->appends(request()->query())->links('pagination::simple-default') }}
    </div>
</section>

{{-- JAVASCRIPT SIMULASI PINJAMAN ADMIN --}}
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const inputJenis = document.getElementById('jenisPinjamanAdmin');
        const inputPinjaman = document.getElementById('jumlahPinjamanAdmin');
        const inputTenor = document.getElementById('tenorPinjamanAdmin');
        const inputBungaDisplay = document.getElementById('inputBungaDisplay');
        const formPinjaman = document.getElementById('formPinjamanAdmin');
        const btnSimpan = document.getElementById('btnSimpanPinjamanAdmin');

        if (!inputJenis || !inputPinjaman || !inputTenor || !formPinjaman || !btnSimpan) {
            return;
        }

        const KODE_POKOK_BUNGA = @json($jenisPokokBunga);
        const KODE_SEMESTER = @json($jenisSemester);

        const PRODUK = {
            [KODE_POKOK_BUNGA]: {
                nama: 'Kredit Pokok Bunga',
                bungaPersen: Number(@json($bungaPokokBunga)),
                bungaBasis: Math.round(Number(@json($bungaPokokBunga)) * 10),
                tenorMin: Number(@json($tenorMinPokokBunga)),
                tenorMax: Number(@json($tenorMaxPokokBunga)),
                defaultTenor: 12,
                deskripsi: 'Angsuran pokok + bunga setiap bulan.',
                getProvisiPersen: function (tenor) {
                    if (tenor === 1) return 1;
                    if (tenor <= 6) return 2;
                    return 3;
                }
            },
            [KODE_SEMESTER]: {
                nama: 'Kredit Semester',
                bungaPersen: Number(@json($bungaSemester)),
                bungaBasis: Math.round(Number(@json($bungaSemester)) * 10),
                tenorMin: Number(@json($tenorMinSemester)),
                tenorMax: Number(@json($tenorMaxSemester)),
                defaultTenor: 6,
                deskripsi: 'Angsuran bunga saja per bulan, pokok dibayar penuh di akhir tenor.',
                getProvisiPersen: function (tenor) {
                    if (tenor <= 3) return 3;
                    return 5;
                }
            }
        };

        const pinjamanMinimal = Number(@json($pinjamanMinimal));
        const pinjamanMaksimal = Number(@json($pinjamanMaksimal));
        let sedangMengirim = false;

        function formatRupiah(angka) {
            return 'Rp ' + new Intl.NumberFormat('id-ID', {
                maximumFractionDigits: 0
            }).format(Math.round(angka));
        }

        function formatPersen(angka) {
            return String(angka).replace('.', ',');
        }

        function tampilkan(id, nilai) {
            const elemen = document.getElementById(id);
            if (elemen) {
                elemen.textContent = nilai;
            }
        }

        function perbaruiOpsiTenor(gunakanOldTenor) {
            const config = PRODUK[inputJenis.value] || PRODUK[KODE_POKOK_BUNGA];
            const oldFromServer = gunakanOldTenor ? Number(inputTenor.dataset.oldTenor) : 0;
            const tenorSaatIni = oldFromServer || Number(inputTenor.value);

            inputTenor.innerHTML = '<option value="">— pilih tenor —</option>';

            for (let i = config.tenorMin; i <= config.tenorMax; i++) {
                const opt = document.createElement('option');
                opt.value = String(i);
                opt.textContent = i + ' bulan';
                inputTenor.appendChild(opt);
            }

            if (tenorSaatIni >= config.tenorMin && tenorSaatIni <= config.tenorMax) {
                inputTenor.value = String(tenorSaatIni);
            } else {
                inputTenor.value = String(config.defaultTenor);
            }

            if (gunakanOldTenor) {
                inputTenor.dataset.oldTenor = '';
            }

            if (inputBungaDisplay) {
                inputBungaDisplay.value = formatPersen(config.bungaPersen) + '% per bulan';
            }

            tampilkan('infoJenisPinjaman', config.deskripsi);
            tampilkan(
                'infoTenorAdmin',
                'Jangka waktu ' + config.tenorMin + ' sampai ' + config.tenorMax + ' bulan.'
            );
        }

        function resetSimulasi() {
            tampilkan('adminSimulasiPokok', 'Rp 0');
            tampilkan('adminSimulasiTenor', '0 bulan');
            tampilkan('adminSimulasiPokokBulanan', 'Rp 0');
            tampilkan('adminSimulasiBungaBulanan', 'Rp 0');
            tampilkan('adminSimulasiTotalBunga', 'Rp 0');
            tampilkan('adminSimulasiTotalKewajiban', 'Rp 0');
            tampilkan('adminPersenProvisi', '0%');
            tampilkan('adminSimulasiProvisi', 'Rp 0');
            tampilkan('adminSimulasiDanaDiterima', 'Rp 0');
            tampilkan('adminSimulasiAngsuran', 'Rp 0');
            tampilkan('adminSimulasiAngsuranTerakhir', 'Rp 0');
        }

        function hitungSimulasi() {
            const jenis = inputJenis.value;
            const config = PRODUK[jenis] || PRODUK[KODE_POKOK_BUNGA];
            const pokok = Number(inputPinjaman.value);
            const tenor = Number(inputTenor.value);

            const nominalValid =
                Number.isInteger(pokok) &&
                pokok >= pinjamanMinimal &&
                pokok <= pinjamanMaksimal;

            const tenorValid =
                Number.isInteger(tenor) &&
                tenor >= config.tenorMin &&
                tenor <= config.tenorMax;

            if (!nominalValid || !tenorValid) {
                resetSimulasi();
                btnSimpan.disabled = true;
                return false;
            }

            const bungaBulanan = Math.round((pokok * config.bungaBasis) / 1000);
            const totalBunga = bungaBulanan * tenor;
            const totalKewajiban = pokok + totalBunga;

            const persenProvisi = config.getProvisiPersen(tenor);
            const nominalProvisi = Math.round((pokok * persenProvisi) / 100);
            const danaDiterima = pokok - nominalProvisi;

            let pokokBulanan = 0;
            let angsuranReguler = 0;
            let angsuranTerakhir = 0;

            if (jenis === KODE_SEMESTER) {
                pokokBulanan = 0;
                angsuranReguler = bungaBulanan;
                angsuranTerakhir = pokok + bungaBulanan;

                tampilkan('labelAngsuranUtama', 'Angsuran Bulanan (Bunga Saja)');
                tampilkan(
                    'subAngsuranUtama',
                    tenor === 2
                        ? 'Dibayar pada bulan ke-1.'
                        : 'Dibayar pada bulan ke-1 s/d bulan ke-' + (tenor - 1) + '.'
                );
                tampilkan(
                    'labelAngsuranTerakhir',
                    'Angsuran Bulan Ke-' + tenor + ' (Pokok + Bunga Terakhir)'
                );
            } else {
                pokokBulanan = pokok / tenor;
                angsuranReguler = Math.floor(totalKewajiban / tenor);
                angsuranTerakhir = totalKewajiban - (angsuranReguler * (tenor - 1));

                tampilkan('labelAngsuranUtama', 'Angsuran Bulanan (Pokok + Bunga)');
                tampilkan(
                    'subAngsuranUtama',
                    tenor === 1
                        ? 'Pembayaran penuh dalam 1 bulan.'
                        : (tenor === 2
                            ? 'Angsuran bulan ke-1.'
                            : 'Angsuran reguler bulan ke-1 s/d bulan ke-' + (tenor - 1) + '.')
                );
                tampilkan('labelAngsuranTerakhir', 'Angsuran Bulan Terakhir');
            }

            tampilkan('adminSimulasiPokok', formatRupiah(pokok));
            tampilkan('adminSimulasiTenor', tenor + ' bulan');
            tampilkan(
                'adminSimulasiPokokBulanan',
                jenis === KODE_SEMESTER ? 'Rp 0 (di akhir)' : formatRupiah(pokokBulanan)
            );
            tampilkan('adminSimulasiBungaBulanan', formatRupiah(bungaBulanan));
            tampilkan('adminSimulasiTotalBunga', formatRupiah(totalBunga));
            tampilkan('adminSimulasiTotalKewajiban', formatRupiah(totalKewajiban));
            tampilkan('adminPersenProvisi', formatPersen(persenProvisi) + '%');
            tampilkan('adminSimulasiProvisi', formatRupiah(nominalProvisi));
            tampilkan('adminSimulasiDanaDiterima', formatRupiah(danaDiterima));
            tampilkan('adminSimulasiAngsuran', formatRupiah(angsuranReguler));
            tampilkan('adminSimulasiAngsuranTerakhir', formatRupiah(angsuranTerakhir));

            btnSimpan.disabled = sedangMengirim;
            return true;
        }

        inputJenis.addEventListener('change', function () {
            perbaruiOpsiTenor(false);
            hitungSimulasi();
        });

        inputPinjaman.addEventListener('input', hitungSimulasi);
        inputTenor.addEventListener('change', hitungSimulasi);

        formPinjaman.addEventListener('submit', function (event) {
            if (sedangMengirim) {
                event.preventDefault();
                return;
            }

            if (!hitungSimulasi() || !formPinjaman.checkValidity()) {
                event.preventDefault();
                formPinjaman.reportValidity();
                return;
            }

            sedangMengirim = true;
            btnSimpan.disabled = true;
            btnSimpan.textContent = 'Menyimpan pengajuan...';
        });

        window.addEventListener('pageshow', function () {
            sedangMengirim = false;
            btnSimpan.textContent = 'Simpan Pengajuan Pinjaman';
            perbaruiOpsiTenor(false);
            hitungSimulasi();
        });

        perbaruiOpsiTenor(true);
        hitungSimulasi();
    });
</script>

@endsection

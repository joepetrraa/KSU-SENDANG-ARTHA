
@extends('layouts.app')
@section('judul', 'Prioritas Penagihan')

@section('isi')

<style>
/* ========================================
   ROADMAP KOLEKTIBILITAS KSU SENDANG ARTHA
======================================== */

.col-roadmap {
    margin: 35px 0 42px;
    padding: 25px;
    border: 1px solid #e5dccb;
    border-radius: 10px;
    background: rgba(255, 255, 255, 0.28);
}

.col-roadmap__header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
    margin-bottom: 24px;
}

.col-roadmap__header .judul-bagian {
    margin: 7px 0;
}

.col-roadmap__description {
    color: #887f70;
    font-size: 13px;
    line-height: 1.7;
}

.col-roadmap__tag {
    padding: 8px 13px;
    border-radius: 30px;
    background: #e9e8dc;
    color: #596044;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1px;
    white-space: nowrap;
}

.col-roadmap__grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 13px;
}

.col-step {
    padding: 18px;
    border: 1px solid transparent;
    border-radius: 9px;
    min-width: 0;
    transition: transform .2s ease, box-shadow .2s ease;
}

.col-step:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(40, 35, 25, .07);
}

.col-step__top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 17px;
}

.col-step__number {
    font-family: Georgia, serif;
    font-size: 27px;
    opacity: .75;
}

.col-step__dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    background: currentColor;
}

.col-step__label {
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.5px;
}

.col-step h3 {
    font-size: 16px;
    margin: 9px 0;
    color: #302e29;
}

.col-step p {
    color: #777267;
    font-size: 12px;
    line-height: 1.7;
    min-height: 62px;
}

.col-step__action {
    display: inline-block;
    margin-top: 9px;
    font-size: 10px;
    font-weight: 700;
}

.col-step--mbm {
    background: #f0f0ed;
    border-color: #deded8;
    color: #667085;
}

.col-step--1 {
    background: #e9effa;
    border-color: #d6e0f0;
    color: #365c96;
}

.col-step--2 {
    background: #fbe9e7;
    border-color: #f1d4d0;
    color: #a43b3b;
}

.col-step--3 {
    background: #fceedf;
    border-color: #f0dfc7;
    color: #a45d25;
}

.col-roadmap__footer {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 20px;
    padding-top: 14px;
    border-top: 1px solid #e5dccb;
    font-size: 11px;
    color: #817968;
}

/* RESPONSIVE */

@media (max-width: 900px) {
    .col-roadmap__grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 550px) {
    .col-roadmap {
        padding: 17px;
    }

    .col-roadmap__header {
        flex-direction: column;
    }

    .col-roadmap__grid {
        grid-template-columns: 1fr;
    }

    .col-step p {
        min-height: auto;
    }
}
</style>

{{-- ========================================
     PEMBUKA HALAMAN
======================================== --}}

<section class="pembuka reveal">
    <div>
        <p class="alineja">Metode · Simple Additive Weighting</p>
        <h1 class="judul-besar">Prioritas penagihan.</h1>
    </div>

    <div class="pembuka__info">
        <p>Pinjaman menunggak:
            <strong>{{ count($peringkat) }}</strong>
        </p>
        <p>Skor = Σ (bobot × nilai ternormalisasi)</p>
    </div>
</section>


{{-- ========================================
     ROADMAP KOLEKTIBILITAS
======================================== --}}

<section class="col-roadmap reveal">

    <div class="col-roadmap__header">
        <div>
            <p class="alineja">
                Monitoring · Kolektibilitas Pinjaman
            </p>

            <h2 class="judul-bagian">
                Roadmap kolektibilitas.
            </h2>

            <p class="col-roadmap__description">
                Tahapan pemantauan pembayaran dan penanganan
                pinjaman anggota KSU Sendang Artha.
            </p>
        </div>

        <span class="col-roadmap__tag">
            COL MONITORING
        </span>
    </div>

    <div class="col-roadmap__grid">

        {{-- MBM --}}
        <article class="col-step col-step--mbm">

            <div class="col-step__top">
                <span class="col-step__number">00</span>
                <span class="col-step__dot"></span>
            </div>

            <span class="col-step__label">MBM</span>

            <h3>Belum waktunya</h3>

            <p>
                Belum memasuki jadwal pembayaran angsuran.
                Pinjaman tetap dipantau secara berkala.
            </p>

            <span class="col-step__action">
                Pemantauan berkala
            </span>
        </article>


        {{-- COL 1 --}}
        <article class="col-step col-step--1">

            <div class="col-step__top">
                <span class="col-step__number">01</span>
                <span class="col-step__dot"></span>
            </div>

            <span class="col-step__label">COL 1</span>

            <h3>Lancar</h3>

            <p>
                Angsuran yang telah jatuh tempo sudah
                dibayar sesuai kewajiban.
            </p>

            <span class="col-step__action">
                Monitoring rutin
            </span>
        </article>


        {{-- COL 2 --}}
        <article class="col-step col-step--2">

            <div class="col-step__top">
                <span class="col-step__number">02</span>
                <span class="col-step__dot"></span>
            </div>

            <span class="col-step__label">COL 2</span>

            <h3>Tunggakan</h3>

            <p>
                Terdapat tunggakan pokok dan/atau bunga
                yang belum dibayarkan.
            </p>

            <span class="col-step__action">
                Pengingat & penagihan
            </span>
        </article>


        {{-- COL 3 --}}
        <article class="col-step col-step--3">

            <div class="col-step__top">
                <span class="col-step__number">03</span>
                <span class="col-step__dot"></span>
            </div>

            <span class="col-step__label">COL 3</span>

            <h3>Jatuh tempo</h3>

            <p>
                Perlu pelunasan atau perpanjangan
                berdasarkan evaluasi petugas.
            </p>

            <span class="col-step__action">
                Penanganan manual
            </span>
        </article>

    </div>

    <div class="col-roadmap__footer">
        <span>Informasi klasifikasi:</span>

        <span>
            MBM, COL 1, COL 2 otomatis · COL 3 manual
        </span>
    </div>

</section>


{{-- ========================================
     TABEL PRIORITAS SAW
======================================== --}}

<section class="reveal">

    <table class="ledger">

        <thead>
            <tr>
                <th>#</th>
                <th>Anggota</th>
                <th>Tunggakan</th>
                <th>Telat</th>
                <th>Skor SAW</th>
                <th>Rekomendasi</th>
                <th></th>
            </tr>
        </thead>

        <tbody>

        @forelse ($peringkat as $b)

            @php
                $p = $b['pinjaman'];

                $tampilNilai = [
                    'tunggakan'  => format_rp_penuh($b['nilai']['tunggakan']),
                    'hari_telat' => $b['nilai']['hari_telat'] . ' hari',
                    'riwayat'    => $b['nilai']['riwayat'] . ' kali',
                    'sisa'       => format_rp_penuh($b['nilai']['sisa']),
                    'risiko'     => number_format(
                        $b['nilai']['risiko'] * 100,
                        1,
                        ',',
                        '.'
                    ) . '%',
                ];
            @endphp

            <tr class="baris"
                data-buka="saw-{{ $p->id }}"
                aria-expanded="false">

                <td>
                    <span class="peringkat__nomor">
                        {{ str_pad($b['peringkat'], 2, '0', STR_PAD_LEFT) }}
                    </span>
                </td>

                <td>
                    <strong>{{ $p->anggota->nama }}</strong>
                    <br>
                    <span class="sub">
                        {{ $p->kode_pinjaman }}
                        ·
                        {{ $p->anggota->no_telepon }}
                    </span>
                </td>

                <td class="angka-tabel">
                    {{ format_rp_penuh($b['nilai']['tunggakan']) }}
                </td>

                <td class="angka-tabel">
                    {{ $b['nilai']['hari_telat'] }} hari
                </td>

                <td class="angka-tabel skor-saw">
                    {{ number_format($b['skor'], 3, ',', '.') }}
                </td>

                <td>
                    <span class="pil {{ $b['skor'] >= 0.7 ? 'pil--berisiko' : ($b['skor'] >= 0.45 ? 'pil--waspada' : 'pil--aman') }}">
                        {{ $b['rekomendasi'] }}
                    </span>
                </td>

                <td class="sel-ikon">
                    <svg width="14" height="14"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true">
                        <path d="m6 9 6 6 6-6"/>
                    </svg>
                </td>

            </tr>


            {{-- DETAIL PERHITUNGAN SAW --}}
            <tr class="baris-rinci" id="saw-{{ $p->id }}">

                <td colspan="7">

                    <div class="rinci rinci--satu">

                        <table class="tabel-rinci">

                            <thead>
                                <tr>
                                    <th>Kriteria</th>
                                    <th>Nilai</th>
                                    <th>Normalisasi</th>
                                    <th>Bobot</th>
                                    <th>Kontribusi</th>
                                </tr>
                            </thead>

                            <tbody>

                            @foreach ($kriteria as $kunci => $k)

                                <tr>

                                    <td>{{ $k['label'] }}</td>

                                    <td class="angka-tabel">
                                        {{ $tampilNilai[$kunci] }}
                                    </td>

                                    <td class="angka-tabel">
                                        {{ number_format($b['normal'][$kunci], 3, ',', '.') }}
                                    </td>

                                    <td class="angka-tabel">
                                        {{ number_format($k['bobot'] * 100, 0) }}%
                                    </td>

                                    <td class="angka-tabel">
                                        {{ number_format(round($k['bobot'] * $b['normal'][$kunci], 4), 4, ',', '.') }}
                                    </td>

                                </tr>

                            @endforeach

                            </tbody>

                        </table>

                    </div>

                </td>

            </tr>

        @empty

            <tr>
                <td colspan="7" class="kosong">
                    Tidak ada tunggakan — seluruh angsuran
                    pinjaman berjalan lancar.
                </td>
            </tr>

        @endforelse

        </tbody>

    </table>

</section>


{{-- ========================================
     BOBOT KRITERIA
======================================== --}}

<style>
    .daftar-bobot {
        list-style: none;
        padding: 0;
        margin-top: 18px;
    }

    .daftar-bobot li {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        padding: 15px 18px;
        border-bottom: 1px solid #e5dccb;
        background: rgba(255, 255, 255, 0.28);
    }

    .daftar-bobot li:first-child {
        border-radius: 9px 9px 0 0;
    }

    .daftar-bobot li:last-child {
        border-bottom: none;
        border-radius: 0 0 9px 9px;
    }

    .daftar-bobot li span {
        color: #594b3b;
        font-size: 13px;
    }

    .daftar-bobot li strong {
        color: #302e29;
        font-size: 14px;
        font-weight: 700;
        text-align: right;
    }

    .catatan-bobot {
        color: #887f70;
        font-size: 13px;
        line-height: 1.7;
        margin-top: 8px;
    }
</style>

<section class="reveal">

    <h2 class="judul-bagian">
        Nilai kriteria
    </h2>

    <p class="catatan-bobot">
        Nilai kriteria pinjaman dengan prioritas penagihan tertinggi
        berdasarkan perhitungan metode SAW.
    </p>

    @if (count($peringkat) > 0)

        @php
            $contoh = $peringkat[0];
        @endphp

        <ul class="daftar-bobot">

            <li>
                <span>Nilai tunggakan (Rp)</span>
                <strong>
                    {{ format_rp_penuh($contoh['nilai']['tunggakan']) }}
                </strong>
            </li>

            <li>
                <span>Lama keterlambatan (hari)</span>
                <strong>
                    {{ $contoh['nilai']['hari_telat'] }} hari
                </strong>
            </li>

            <li>
                <span>Riwayat keterlambatan (kali)</span>
                <strong>
                    {{ $contoh['nilai']['riwayat'] }} kali
                </strong>
            </li>

            <li>
                <span>Sisa kewajiban (Rp)</span>
                <strong>
                    {{ format_rp_penuh($contoh['nilai']['sisa']) }}
                </strong>
            </li>

            <li>
                <span>Probabilitas gagal bayar</span>
                <strong>
                    {{ number_format($contoh['nilai']['risiko'] * 100, 1, ',', '.') }}%
                </strong>
            </li>

        </ul>

    @else

        <p class="catatan-bobot">
            Belum ada data pinjaman untuk ditampilkan.
        </p>

    @endif

</section>

@endsection

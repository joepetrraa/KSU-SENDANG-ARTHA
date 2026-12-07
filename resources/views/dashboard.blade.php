
@extends('layouts.app')
@section('judul', 'Ringkasan')

@section('isi')
<section class="pembuka reveal">
    <div>
        <p class="alineja">Ringkasan · {{ now()->translatedFormat('l, d F Y') }}</p>
        <h1 class="judul-besar">Kondisi kredit<br>pada hari ini.</h1>
    </div>

    <div class="pembuka__info">
        @if ($model)
            <p>Model dilatih {{ $model->trained_at->translatedFormat('d M Y, H:i') }}</p>
            <p>Akurasi data latih <strong>{{ round($model->accuracy * 100, 1) }}%</strong></p>
        @else
        @endif
    </div>
</section>

{{-- RINGKASAN ANGKA --}}
<section class="pita-angka reveal">
    <div class="pita-angka__item">
        <span class="pita-angka__angka">{{ number_format($totalAnggota, 0, ',', '.') }}</span>
        <span class="pita-angka__label">Anggota terdaftar</span>
    </div>

    <div class="pita-angka__item">
        <span class="pita-angka__angka">{{ number_format($jumlahBerjalan, 0, ',', '.') }}</span>
        <span class="pita-angka__label">Pinjaman berjalan</span>
    </div>

    <div class="pita-angka__item">
        <span class="pita-angka__angka">{{ format_rp($nilaiBerjalan) }}</span>
        <span class="pita-angka__label">Plafon berjalan</span>
    </div>

    <div class="pita-angka__item">
        <span class="pita-angka__angka">{{ format_rp($tunggakan) }}</span>
        <span class="pita-angka__label">Tunggakan berjalan</span>
    </div>

    <div class="pita-angka__item">
        <span class="pita-angka__angka">{{ number_format($rasio, 1, ',', '.') }}%</span>
        <span class="pita-angka__label">Rasio tunggakan</span>
    </div>
</section>

{{-- ANALISIS NPL DAN TAHAPAN PEMANTAUAN --}}
<section class="panel utama reveal">
    <div>
        <p class="alineja">Analisis kualitas kredit</p>
        <h2 class="judul-bagian">Non-Performing Loan (NPL)</h2>

        <p class="angka-jumbo">
            {{ number_format($npl, 2, ',', '.') }}%
            <small>Rasio NPL</small>
        </p>

        <p class="catatan">
            Total outstanding pokok:
            <strong>{{ format_rp($totalOutstanding) }}</strong>
        </p>

        <p class="catatan">
            Outstanding pinjaman bermasalah:
            <strong>{{ format_rp($outstandingBermasalah) }}</strong>
        </p>

        <p class="catatan">
            Rasio NPL memakai klasifikasi kualitas kredit COL 1–5.
            Dalam perhitungan ini, pinjaman bermasalah mencakup COL 3–5.
        </p>
    </div>

    <div>
        <h2 class="judul-bagian">Tahapan Pemantauan Pinjaman</h2>

        <dl class="legenda">
            <div>
                <dt>00 · MBM</dt>
                <dd>Belum waktunya membayar angsuran</dd>
            </div>

            <div>
                <dt>01 · COL 1</dt>
                <dd>Lancar</dd>
            </div>

            <div>
                <dt>02 · COL 2</dt>
                <dd>Tunggakan</dd>
            </div>

            <div>
                <dt>03 · COL 3</dt>
                <dd>Jatuh tempo · Evaluasi petugas</dd>
            </div>
        </dl>
    </div>
</section>`

{{-- PROYEKSI RISIKO DAN TREN TUNGGAKAN --}}
<section class="panel utama reveal">
    <div>
        <h2 class="judul-bagian">Proyeksi risiko pinjaman berjalan</h2>
        <p class="angka-jumbo">{{ $jumlahBerjalan }} <small>pinjaman</small></p>

        @php $total = max(array_sum($distribusi), 1); @endphp

        <div class="batang-distribusi" role="img" aria-label="Distribusi risiko pinjaman berjalan">
            <span style="width: {{ round($distribusi['Aman'] / $total * 100) }}%; background: var(--sage);"></span>
            <span style="width: {{ round($distribusi['Waspada'] / $total * 100) }}%; background: var(--fajar);"></span>
            <span style="width: {{ round($distribusi['Berisiko'] / $total * 100) }}%; background: var(--terracotta);"></span>
        </div>

        <dl class="legenda">
            <div><dt class="titik titik--sage"></dt><dd>Aman — {{ $distribusi['Aman'] }} pinjaman</dd></div>
            <div><dt class="titik titik--fajar"></dt><dd>Waspada — {{ $distribusi['Waspada'] }} pinjaman</dd></div>
            <div><dt class="titik titik--terracotta"></dt><dd>Berisiko — {{ $distribusi['Berisiko'] }} pinjaman</dd></div>
        </dl>

        <p class="catatan">
            Kategori dari model regresi logistik: Aman &lt; 25%,
            Waspada 25–50%, Berisiko &gt; 50%.
        </p>
    </div>

    <div>
        <h2 class="judul-bagian">Tunggakan per bulan jatuh tempo</h2>

        @php $maksTren = max(max(array_column($tren, 'nilai')), 1); @endphp

        <svg class="grafik" viewBox="0 0 360 150" role="img" aria-label="Tren tunggakan enam bulan terakhir">
            <line x1="24" y1="112" x2="336" y2="112" class="grafik__poros"/>

            @foreach ($tren as $i => $t)
                @php
                    $x = 34 + $i * 58;
                    $y = 112 - ($t['nilai'] / $maksTren) * 78;
                @endphp

                @if (! $loop->first)
                    @php
                        $px = 34 + ($i - 1) * 58;
                        $py = 112 - ($tren[$i - 1]['nilai'] / $maksTren) * 78;
                    @endphp
                    <line x1="{{ $px }}" y1="{{ $py }}" x2="{{ $x }}" y2="{{ $y }}" class="grafik__garis"/>
                @endif

                <circle cx="{{ $x }}" cy="{{ $y }}" r="3.5" class="grafik__titik"/>

                <text x="{{ $x }}" y="{{ $y - 10 }}" text-anchor="middle" class="grafik__nilai">
                    {{ $t['nilai'] > 0 ? format_pendek($t['nilai']) : '—' }}
                </text>

                <text x="{{ $x }}" y="134" text-anchor="middle" class="grafik__label">
                    {{ $t['bulan'] }}
                </text>
            @endforeach
        </svg>

        <p class="catatan">
            Enam bulan terakhir, dihitung dari angsuran belum terbayar
            yang jatuh tempo pada bulan tersebut.
        </p>
    </div>
</section>

{{-- PRIORITAS PENAGIHAN --}}
<section class="reveal">
    <div class="bagian-kepala">
        <div>
            <h2 class="judul-bagian">Prioritas penagihan</h2>
            <p class="catatan">
                Peringkat metode SAW atas pinjaman berjalan yang menunggak.
            </p>
        </div>

        <a class="tautan-panah" href="{{ route('prioritas') }}">
            Peringkat lengkap
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M7 17 17 7"/>
                <path d="M8 7h9v9"/>
            </svg>
        </a>
    </div>

    @if (count($prioritas) === 0)
        <p class="kosong">Tidak ada tunggakan — seluruh angsuran berjalan lancar.</p>
    @else
        <ol class="peringkat">
            @foreach ($prioritas as $b)
                <li class="peringkat__baris">
                    <span class="peringkat__nomor">
                        {{ str_pad($b['peringkat'], 2, '0', STR_PAD_LEFT) }}
                    </span>

                    <div class="peringkat__identitas">
                        <strong>{{ $b['pinjaman']->anggota->nama }}</strong>
                        <span>
                            {{ $b['pinjaman']->kode_pinjaman }}
                            · {{ $b['pinjaman']->anggota->kode_anggota }}
                        </span>
                    </div>

                    <div class="peringkat__angka">
                        <strong>{{ format_rp($b['tunggakan']) }}</strong>
                        <span>terlambat {{ $b['hari_telat'] }} hari</span>
                    </div>

                    <span class="pil {{ $b['skor'] >= 0.7 ? 'pil--berisiko' : ($b['skor'] >= 0.45 ? 'pil--waspada' : 'pil--aman') }}">
                        {{ $b['rekomendasi'] }}
                    </span>
                </li>
            @endforeach
        </ol>
    @endif
</section>
@endsection

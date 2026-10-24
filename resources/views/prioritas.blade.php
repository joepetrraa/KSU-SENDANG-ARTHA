@extends('layouts.app')
@section('judul', 'Prioritas Penagihan')

@section('isi')
<section class="pembuka reveal">
    <div>
        <p class="alineja">Metode · Simple Additive Weighting</p>
        <h1 class="judul-besar">Prioritas penagihan.</h1>
    </div>
    <div class="pembuka__info">
        <p>Pinjaman menunggak: <strong>{{ count($peringkat) }}</strong></p>
        <p>Skor = Σ (bobot × nilai ternormalisasi)</p>
    </div>
</section>

<section class="reveal">
    <table class="ledger">
        <thead><tr><th>#</th><th>Anggota</th><th>Tunggakan</th><th>Telat</th><th>Skor SAW</th><th>Rekomendasi</th><th></th></tr></thead>
        <tbody>
        @forelse ($peringkat as $b)
            @php
                $p = $b['pinjaman'];
                $tampilNilai = [
                    'tunggakan'  => format_rp_penuh($b['nilai']['tunggakan']),
                    'hari_telat' => $b['nilai']['hari_telat'] . ' hari',
                    'riwayat'    => $b['nilai']['riwayat'] . ' kali',
                    'sisa'       => format_rp_penuh($b['nilai']['sisa']),
                    'risiko'     => number_format($b['nilai']['risiko'] * 100, 1, ',', '.') . '%',
                ];
            @endphp
            <tr class="baris" data-buka="saw-{{ $p->id }}" aria-expanded="false">
                <td><span class="peringkat__nomor">{{ str_pad($b['peringkat'], 2, '0', STR_PAD_LEFT) }}</span></td>
                <td><strong>{{ $p->anggota->nama }}</strong><br><span class="sub">{{ $p->kode_pinjaman }} · {{ $p->anggota->no_telepon }}</span></td>
                <td class="angka-tabel">{{ format_rp_penuh($b['nilai']['tunggakan']) }}</td>
                <td class="angka-tabel">{{ $b['nilai']['hari_telat'] }} hari</td>
                <td class="angka-tabel skor-saw">{{ number_format($b['skor'], 3, ',', '.') }}</td>
                <td><span class="pil {{ $b['skor'] >= 0.7 ? 'pil--berisiko' : ($b['skor'] >= 0.45 ? 'pil--waspada' : 'pil--aman') }}">{{ $b['rekomendasi'] }}</span></td>
                <td class="sel-ikon"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></td>
            </tr>
            <tr class="baris-rinci" id="saw-{{ $p->id }}">
                <td colspan="7">
                    <div class="rinci rinci--satu">
                        <table class="tabel-rinci">
                            <thead><tr><th>Kriteria</th><th>Nilai</th><th>Normalisasi</th><th>Bobot</th><th>Kontribusi</th></tr></thead>
                            <tbody>
                            @foreach ($kriteria as $kunci => $k)
                                <tr>
                                    <td>{{ $k['label'] }}</td>
                                    <td class="angka-tabel">{{ $tampilNilai[$kunci] }}</td>
                                    <td class="angka-tabel">{{ number_format($b['normal'][$kunci], 3, ',', '.') }}</td>
                                    <td class="angka-tabel">{{ number_format($k['bobot'] * 100, 0) }}%</td>
                                    <td class="angka-tabel">{{ number_format(round($k['bobot'] * $b['normal'][$kunci], 4), 4, ',', '.') }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="kosong">Tidak ada tunggakan — seluruh angsuran pinjaman berjalan lancar.</td></tr>
        @endforelse
        </tbody>
    </table>
</section>

<section class="reveal">
    <h2 class="judul-bagian">Bobot kriteria</h2>
    <p class="catatan">Bobot dapat disesuaikan di <code>app/Services/Dss/CollectionRanker.php</code>. Semua kriteria bersifat benefit — nilai lebih besar berarti prioritas lebih tinggi.</p>
    <ul class="daftar-bobot">
        @foreach ($kriteria as $k)
            <li><span>{{ $k['label'] }}</span><strong>{{ number_format($k['bobot'] * 100, 0) }}%</strong></li>
        @endforeach
    </ul>
</section>
@endsection

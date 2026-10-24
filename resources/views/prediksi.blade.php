@extends('layouts.app')
@section('judul', 'Prediksi Gagal Bayar')

@section('isi')
<section class="pembuka reveal">
    <div>
        <p class="alineja">Model · Regresi logistik</p>
        <h1 class="judul-besar">Prediksi gagal bayar.</h1>
    </div>
    <div class="pembuka__info">
        @if ($model)
            <p>Akurasi data latih <strong>{{ round($model->accuracy * 100, 1) }}%</strong></p>
            <p>Dilatih {{ $model->trained_at->diffForHumans() }}</p>
        @else
            <p>Model belum dilatih — jalankan <code>php artisan dss:train</code></p>
        @endif
    </div>
</section>

<section class="reveal">
    <p class="catatan catatan--lead">Setiap pinjaman berjalan dinilai dari enam fitur (rasio angsuran, riwayat keterlambatan, tenur anggota, jumlah pinjaman sebelumnya, jaminan, dan stabilitas pekerjaan). Klik baris untuk melihat faktor yang paling mendorong skornya.</p>
    <table class="ledger">
        <thead><tr>
            <th>Kode</th><th>Anggota</th><th>Plafon</th><th>Angsuran / bln</th><th>Probabilitas</th><th>Kategori</th><th></th>
        </tr></thead>
        <tbody>
        @foreach ($hasil as $h)
            @php $p = $h['pinjaman']; $s = $h['skor']; @endphp
            <tr class="baris" data-buka="rinci-{{ $p->id }}" aria-expanded="false">
                <td class="angka-tabel">{{ $p->kode_pinjaman }}</td>
                <td><strong>{{ $p->anggota->nama }}</strong><br><span class="sub">{{ $p->anggota->kode_anggota }}</span></td>
                <td class="angka-tabel">{{ format_rp($p->jumlah_pinjaman) }}</td>
                <td class="angka-tabel">{{ format_rp($p->angsuranBulanan()) }}</td>
                <td>
                    @if ($s['probabilitas'] !== null)
                        <div class="peluang">
                            <span class="peluang__trek"><span class="peluang__isi" style="width: {{ round($s['probabilitas'] * 100) }}%"></span></span>
                            {{ number_format($s['persen'], 1, ',', '.') }}%
                        </div>
                    @else
                        <span class="sub">—</span>
                    @endif
                </td>
                <td><span class="pil {{ kelas_kategori($s['kategori']) }}">{{ $s['kategori'] }}</span></td>
                <td class="sel-ikon"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></td>
            </tr>
            <tr class="baris-rinci" id="rinci-{{ $p->id }}">
                <td colspan="7">
                    <div class="rinci">
                        <div>
                            <h3>Faktor dominan</h3>
                            @if (count($s['faktor']))
                                @php $maksF = max(array_map(fn ($f) => abs($f['kontribusi']), $s['faktor'])) ?: 1; @endphp
                                <div class="faktor">
                                @foreach ($s['faktor'] as $f)
                                    <div class="faktor__baris">
                                        <span>{{ $f['nama'] }}</span>
                                        <span class="faktor__trek"><span class="faktor__isi {{ $f['kontribusi'] >= 0 ? 'naik' : 'turun' }}" style="width: {{ round(abs($f['kontribusi']) / $maksF * 100) }}%"></span></span>
                                        <span class="angka-tabel">{{ number_format($f['kontribusi'], 2, ',', '.') }}</span>
                                    </div>
                                @endforeach
                                </div>
                                <p class="catatan">Nilai positif (terracotta) mendorong risiko naik; negatif (sage) menurunkan risiko.</p>
                            @else
                                <p class="catatan">Belum ada model terlatih.</p>
                            @endif
                        </div>
                        <div>
                            <h3>Data fitur</h3>
                            <dl class="fitur">
                                @foreach ($s['fitur'] as $namaFitur => $nilaiFitur)
                                    <div><dt>{{ $namaFitur }}</dt><dd>{{ $nilaiFitur }}</dd></div>
                                @endforeach
                            </dl>
                        </div>
                    </div>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</section>
@endsection

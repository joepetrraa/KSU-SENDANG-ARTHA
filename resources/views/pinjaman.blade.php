@extends('layouts.app')
@section('judul', 'Pinjaman')

@section('isi')
<section class="pembuka reveal">
    <div>
        <p class="alineja">Buku pinjaman</p>
        <h1 class="judul-besar">Seluruh pinjaman.</h1>
    </div>
    <nav class="saring">
        @foreach (['' => 'Semua', 'berjalan' => 'Berjalan', 'lunas' => 'Lunas', 'gagal' => 'Gagal'] as $k => $label)
            <a href="{{ route('pinjaman.index', array_filter(['status' => $k])) }}" @class(['saring__tautan', 'aktif' => $status === $k])>{{ $label }}</a>
        @endforeach
    </nav>
</section>

@if ($skor)
    @php $s = $skor['hasil']; @endphp
    <section class="panel-hasil reveal tampak">
        <div>
            <p class="alineja">Hasil skoring pengajuan baru</p>
            <p class="panel-hasil__judul">{{ $skor['pinjaman']->kode_pinjaman }} — {{ $skor['pinjaman']->anggota->nama }}</p>
            <p class="catatan">{{ format_rp_penuh($skor['pinjaman']->jumlah_pinjaman) }} · {{ $skor['pinjaman']->tenor_bulan }} bulan · angsuran {{ format_rp($skor['pinjaman']->angsuranBulanan()) }} / bulan</p>
        </div>
        <div class="panel-hasil__skor">
            <span class="pil {{ kelas_kategori($s['kategori']) }}">{{ $s['kategori'] }}</span>
            <span class="panel-hasil__peluang">{{ $s['persen'] !== null ? number_format($s['persen'], 1, ',', '.') . '%' : '—' }}<small>probabilitas gagal bayar</small></span>
        </div>
    </section>
@endif

<section class="reveal">
    <details class="lipat">
        <summary>Ajukan pinjaman baru <span class="sub">— langsung diskor oleh model</span></summary>
        <form method="POST" action="{{ route('pinjaman.store') }}" class="form-pinjaman">
            @csrf
            <label>Anggota
                <select class="lahan" name="anggota_id" required>
                    <option value="">— pilih anggota —</option>
                    @foreach ($anggota as $a)
                        <option value="{{ $a->id }}">{{ $a->kode_anggota }} · {{ $a->nama }}</option>
                    @endforeach
                </select>
            </label>
            <label>Jumlah pinjaman (Rp)
                <input class="lahan" type="number" name="jumlah_pinjaman" min="500000" step="50000" value="5000000" required>
            </label>
            <label>Tenor (bulan)
                <input class="lahan" type="number" name="tenor_bulan" min="3" max="60" value="12" required>
            </label>
            <label>Bunga flat total (%)
                <input class="lahan" type="number" name="bunga_persen" min="0" max="30" step="0.5" value="10" required>
            </label>
            <label>Tujuan
                <input class="lahan" type="text" name="tujuan" placeholder="Modal usaha…" required>
            </label>
            <label class="kotak-centang">
                <input type="checkbox" name="jaminan" value="1"> Ada jaminan
            </label>
            <div class="form-pinjaman__aksi">
                <button class="tombol" type="submit">Simpan &amp; skoring</button>
            </div>
        </form>
    </details>
</section>

<section class="reveal">
    <table class="ledger">
        <thead><tr><th>Kode</th><th>Anggota</th><th>Plafon</th><th>Tenor</th><th>Mulai</th><th>Tunggakan</th><th>Status</th></tr></thead>
        <tbody>
        @foreach ($daftar as $p)
            <tr>
                <td class="angka-tabel">{{ $p->kode_pinjaman }}</td>
                <td><strong>{{ $p->anggota->nama }}</strong><br><span class="sub">{{ $p->tujuan }}</span></td>
                <td class="angka-tabel">{{ format_rp($p->jumlah_pinjaman) }}</td>
                <td class="angka-tabel">{{ $p->tenor_bulan }} bln</td>
                <td class="angka-tabel">{{ $p->tanggal_mulai->translatedFormat('d M Y') }}</td>
                <td class="angka-tabel {{ $p->tunggakan() > 0 ? 'merah' : '' }}">{{ $p->tunggakan() > 0 ? format_rp($p->tunggakan()) : '—' }}</td>
                <td><span class="pil {{ $p->status === 'gagal' ? 'pil--berisiko' : ($p->status === 'berjalan' ? 'pil--aman' : 'pil--netral') }}">{{ ucfirst($p->status) }}</span></td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <div class="halaman-tautan">{{ $daftar->links('pagination::simple-default') }}</div>
</section>
@endsection 

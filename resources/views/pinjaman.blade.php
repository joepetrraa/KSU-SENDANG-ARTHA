
@extends('layouts.app')

@section('judul', 'Pinjaman')

@section('isi')

{{-- HEADER DAN FILTER --}}
<section class="pembuka reveal">
    <div>
        <p class="alineja">Buku pinjaman</p>
        <h1 class="judul-besar">Seluruh pinjaman.</h1>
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


{{-- VALIDASI --}}
@if ($errors->any())
    <section class="reveal">
        <div class="panel-hasil">
            @foreach ($errors->all() as $error)
                <p class="merah">{{ $error }}</p>
            @endforeach
        </div>
    </section>
@endif


{{-- HASIL SKORING --}}
@if (!empty($skor))
    @php
        $s = $skor['hasil'];
        $pinjamanSkor = $skor['pinjaman'];
    @endphp

    <section class="panel-hasil reveal tampak">
        <div>
            <p class="alineja">Hasil skoring pengajuan</p>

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
                <small>probabilitas gagal bayar</small>
            </span>
        </div>
    </section>
@endif


{{-- FORM TAMBAH PINJAMAN ADMIN --}}
<section class="reveal">
    <details class="lipat">
        <summary>
            Tambah pinjaman baru
            <span class="sub">— input oleh Admin</span>
        </summary>

        <form
            method="POST"
            action="{{ route('pinjaman.store') }}"
            class="form-pinjaman"
        >
            @csrf

            <label>
                Anggota
                <select class="lahan" name="anggota_id" required>
                    <option value="">— pilih anggota —</option>

                    @foreach ($anggota as $a)
                        <option
                            value="{{ $a->id }}"
                            {{ old('anggota_id') == $a->id ? 'selected' : '' }}
                        >
                            {{ $a->kode_anggota }} · {{ $a->nama }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label>
                Jumlah pinjaman (Rp)
                <input
                    class="lahan"
                    type="number"
                    name="jumlah_pinjaman"
                    min="500000"
                    max="500000000"
                    step="50000"
                    value="{{ old('jumlah_pinjaman', 5000000) }}"
                    required
                >
            </label>

            <label>
                Tenor (bulan)
                <input
                    class="lahan"
                    type="number"
                    name="tenor_bulan"
                    min="3"
                    max="60"
                    value="{{ old('tenor_bulan', 12) }}"
                    required
                >
            </label>

            <label>
                Bunga flat total (%)
                <input
                    class="lahan"
                    type="number"
                    name="bunga_persen"
                    min="0"
                    max="30"
                    step="0.01"
                    value="{{ old('bunga_persen', 10) }}"
                    required
                >
            </label>

            <label>
                Tujuan
                <input
                    class="lahan"
                    type="text"
                    name="tujuan"
                    value="{{ old('tujuan') }}"
                    placeholder="Modal usaha..."
                    required
                >
            </label>

            <label class="kotak-centang">
                <input
                    type="checkbox"
                    name="jaminan"
                    value="1"
                    {{ old('jaminan') ? 'checked' : '' }}
                >
                Ada jaminan
            </label>

            <div class="form-pinjaman__aksi">
                <button class="tombol" type="submit">
                    Simpan Pinjaman
                </button>
            </div>
        </form>
    </details>
</section>


{{-- DAFTAR PINJAMAN --}}
<section class="reveal">

    <div style="width:100%; overflow-x:auto;">

        <table class="ledger" style="min-width:850px; width:100%;">

            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Anggota</th>
                    <th>Plafon</th>
                    <th>Tenor</th>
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

                        $nilaiTunggakan = $p->status === 'berjalan'
                            ? $p->tunggakan()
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
                        </td>

                        {{-- JUMLAH PINJAMAN --}}
                        <td class="angka-tabel">
                            {{ format_rp($p->jumlah_pinjaman) }}
                        </td>

                        {{-- TENOR --}}
                        <td class="angka-tabel">
                            {{ $p->tenor_bulan }} bln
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
                            {{ $nilaiTunggakan > 0
                                ? format_rp($nilaiTunggakan)
                                : '—' }}
                        </td>

                        {{-- STATUS --}}
                        <td>
                            <span class="pil {{ $kelasStatus }}">
                                {{ ucfirst($p->status) }}
                            </span>
                        </td>

                        {{-- KEPUTUSAN ADMIN --}}
                        <td>
                            @if ($p->status === 'menunggu')

                                <div style="display:flex; flex-direction:column; gap:10px; min-width:170px;">

                                    {{-- FORM PERSETUJUAN --}}
                                    <form
                                        method="POST"
                                        action="{{ route('pinjaman.setujui', $p->id) }}"
                                        style="display:flex; flex-direction:column; gap:8px;"
                                        onsubmit="return confirm('Apakah Anda yakin ingin menyetujui pengajuan ini?')"
                                    >
                                        @csrf

                                        <label>
                                            Bunga flat total (%)

                                            <input
                                                class="lahan"
                                                type="number"
                                                name="bunga_persen"
                                                min="0"
                                                max="30"
                                                step="0.01"
                                                placeholder="Contoh: 10"
                                                required
                                            >
                                        </label>

                                        <button type="submit" class="tombol">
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
                                            style="margin-top:10px;"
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
                                                onclick="return confirm('Yakin menolak pengajuan ini?')"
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
                            colspan="8"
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
        {{ $daftar->links('pagination::simple-default') }}
    </div>

</section>

@endsection

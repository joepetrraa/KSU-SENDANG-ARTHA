<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class Pinjaman extends Model
{
    protected $table = 'pinjaman';

    protected $guarded = [];

    /**
     * Status pinjaman.
     */
    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_BERJALAN = 'berjalan';
    public const STATUS_DITOLAK = 'ditolak';
    public const STATUS_LUNAS = 'lunas';
    public const STATUS_GAGAL = 'gagal';

    /**
     * Ketentuan bunga tetap lama koperasi.
     */
    public const BUNGA_TETAP = 2.00;

    /**
     * Metode perhitungan bunga.
     */
    public const BUNGA_FLAT_TOTAL = 'flat_total';
    public const BUNGA_FLAT_BULANAN = 'flat_bulanan';

    /**
     * Produk pinjaman USP Sendang Artha (berlaku mulai 01 Agustus 2024).
     */
    public const JENIS_POKOK_BUNGA = 'pokok_bunga';
    public const JENIS_SEMESTER = 'semester';

    public const BUNGA_POKOK_BUNGA = 1.60;
    public const BUNGA_SEMESTER = 2.00;

    public const TENOR_MIN_POKOK_BUNGA = 1;
    public const TENOR_MAX_POKOK_BUNGA = 36;

    public const TENOR_MIN_SEMESTER = 2;
    public const TENOR_MAX_SEMESTER = 6;

    public const DAFTAR_JENIS = [
        self::JENIS_POKOK_BUNGA,
        self::JENIS_SEMESTER,
    ];

    public const LABEL_JENIS = [
        self::JENIS_POKOK_BUNGA => 'Kredit Pokok Bunga',
        self::JENIS_SEMESTER => 'Kredit Semester',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_keputusan' => 'date',
        'jaminan' => 'boolean',
        'bunga_persen' => 'decimal:2',
        'provisi_persen' => 'decimal:2',
        'biaya_provisi' => 'integer',
        'dana_diterima' => 'integer',
    ];

    /**
     * Relasi ke anggota.
     */
    public function anggota(): BelongsTo
    {
        return $this->belongsTo(Anggota::class);
    }

    /**
     * Relasi ke angsuran.
     */
    public function angsuran(): HasMany
    {
        return $this->hasMany(Angsuran::class);
    }

    /**
     * Memeriksa apakah pengajuan masih menunggu.
     */
    public function menungguPersetujuan(): bool
    {
        return $this->status === self::STATUS_MENUNGGU;
    }

    /**
     * Memeriksa apakah pinjaman sudah disetujui.
     */
    public function sudahDisetujui(): bool
    {
        return in_array($this->status, [
            self::STATUS_BERJALAN,
            self::STATUS_LUNAS,
            self::STATUS_GAGAL,
        ], true);
    }

    /**
     * Memeriksa apakah pengajuan ditolak.
     */
    public function ditolak(): bool
    {
        return $this->status === self::STATUS_DITOLAK;
    }

    /**
     * Cek jenis produk pinjaman baru.
     */
    public function adalahKreditPokokBunga(): bool
    {
        return ($this->jenis_pinjaman ?? null) === self::JENIS_POKOK_BUNGA;
    }

    public function adalahKreditSemester(): bool
    {
        return ($this->jenis_pinjaman ?? null) === self::JENIS_SEMESTER;
    }

    /**
     * Label produk pinjaman untuk ditampilkan di Blade.
     */
    public function labelJenis(): string
    {
        if ($this->jenis_pinjaman && isset(self::LABEL_JENIS[$this->jenis_pinjaman])) {
            return self::LABEL_JENIS[$this->jenis_pinjaman];
        }

        return $this->menggunakanBungaBulanan()
            ? 'Bunga Flat 2% (Lama)'
            : 'Flat Total (Lama)';
    }

    /**
     * Menentukan apakah menggunakan bunga bulanan.
     *
     * Pinjaman lama tetap menggunakan flat total
     * agar kewajiban sebelumnya tidak berubah.
     */
    public function menggunakanBungaBulanan(): bool
    {
        return $this->adalahKreditPokokBunga()
            || $this->adalahKreditSemester()
            || ($this->metode_bunga ?? self::BUNGA_FLAT_TOTAL) === self::BUNGA_FLAT_BULANAN;
    }

    /**
     * Mengambil persentase bunga pinjaman.
     */
    public function persentaseBunga(): float
    {
        if ($this->adalahKreditPokokBunga()) {
            return self::BUNGA_POKOK_BUNGA;
        }

        if ($this->adalahKreditSemester()) {
            return self::BUNGA_SEMESTER;
        }

        if ($this->menggunakanBungaBulanan()) {
            return self::BUNGA_TETAP;
        }

        return (float) $this->bunga_persen;
    }

    /**
     * Menghitung persentase biaya admin / provisi berdasarkan produk dan tenor.
     */
    public static function hitungProvisiPersen(string $jenis, int $tenor): float
    {
        if ($tenor <= 0) {
            return 0.0;
        }

        if ($jenis === self::JENIS_POKOK_BUNGA) {
            if ($tenor === 1) {
                return 1.0;
            }

            if ($tenor <= 6) {
                return 2.0;
            }

            return 3.0;
        }

        if ($jenis === self::JENIS_SEMESTER) {
            if ($tenor <= 3) {
                return 3.0;
            }

            return 5.0;
        }

        return 0.0;
    }

    /**
     * Menghitung seluruh komponen pinjaman baru (bunga, provisi, angsuran).
     */
    public static function hitungKetentuan(string $jenis, int $pokok, int $tenor): array
    {
        if (!in_array($jenis, self::DAFTAR_JENIS, true)) {
            throw new InvalidArgumentException('Jenis pinjaman tidak valid.');
        }

        if ($tenor <= 0 || $pokok <= 0) {
            return [
                'jenis_pinjaman' => $jenis,
                'metode_bunga' => self::BUNGA_FLAT_BULANAN,
                'bunga_persen' => $jenis === self::JENIS_POKOK_BUNGA
                    ? self::BUNGA_POKOK_BUNGA
                    : self::BUNGA_SEMESTER,
                'bunga_bulanan' => 0,
                'total_bunga' => 0,
                'total_kewajiban' => 0,
                'provisi_persen' => 0.0,
                'biaya_provisi' => 0,
                'dana_diterima' => 0,
                'angsuran_reguler' => 0,
                'angsuran_terakhir' => 0,
            ];
        }

        $bungaBasis = $jenis === self::JENIS_POKOK_BUNGA ? 16 : 20;
        $bungaPersen = $jenis === self::JENIS_POKOK_BUNGA
            ? self::BUNGA_POKOK_BUNGA
            : self::BUNGA_SEMESTER;

        $bungaBulanan = (int) round(($pokok * $bungaBasis) / 1000);
        $totalBunga = $bungaBulanan * $tenor;
        $totalKewajiban = $pokok + $totalBunga;

        if ($jenis === self::JENIS_SEMESTER) {
            $angsuranReguler = $bungaBulanan;
            $angsuranTerakhir = $pokok + $bungaBulanan;
        } else {
            $angsuranReguler = (int) floor($totalKewajiban / $tenor);
            $angsuranTerakhir = $totalKewajiban - ($angsuranReguler * ($tenor - 1));
        }

        $provisiPersen = self::hitungProvisiPersen($jenis, $tenor);
        $biayaProvisi = (int) round(($pokok * $provisiPersen) / 100);
        $danaDiterima = $pokok - $biayaProvisi;

        return [
            'jenis_pinjaman' => $jenis,
            'metode_bunga' => self::BUNGA_FLAT_BULANAN,
            'bunga_persen' => $bungaPersen,
            'bunga_bulanan' => $bungaBulanan,
            'total_bunga' => $totalBunga,
            'total_kewajiban' => $totalKewajiban,
            'provisi_persen' => $provisiPersen,
            'biaya_provisi' => $biayaProvisi,
            'dana_diterima' => $danaDiterima,
            'angsuran_reguler' => $angsuranReguler,
            'angsuran_terakhir' => $angsuranTerakhir,
        ];
    }

    /**
     * Mengambil persentase biaya admin / provisi pinjaman ini.
     */
    public function persentaseProvisi(): float
    {
        if (($this->provisi_persen ?? null) !== null && (float) $this->provisi_persen > 0) {
            return (float) $this->provisi_persen;
        }

        if ($this->jenis_pinjaman) {
            return self::hitungProvisiPersen(
                (string) $this->jenis_pinjaman,
                (int) $this->tenor_bulan
            );
        }

        return 0.0;
    }

    /**
     * Nominal biaya admin / provisi.
     */
    public function biayaProvisi(): float
    {
        if (($this->biaya_provisi ?? null) !== null && (float) $this->biaya_provisi > 0) {
            return (float) $this->biaya_provisi;
        }

        return round(((float) $this->jumlah_pinjaman * $this->persentaseProvisi()) / 100);
    }

    /**
     * Dana bersih yang diterima anggota setelah dipotong provisi.
     */
    public function danaDiterima(): float
    {
        if (($this->dana_diterima ?? null) !== null && (float) $this->dana_diterima > 0) {
            return (float) $this->dana_diterima;
        }

        return max(0, (float) $this->jumlah_pinjaman - $this->biayaProvisi());
    }

    /**
     * Menghitung pokok angsuran setiap bulan.
     *
     * Untuk Kredit Semester bernilai 0 karena pokok dibayar penuh di akhir tenor.
     */
    public function pokokBulanan(): float
    {
        $tenor = (int) $this->tenor_bulan;

        if ($tenor <= 0 || $this->adalahKreditSemester()) {
            return 0;
        }

        return (float) $this->jumlah_pinjaman / $tenor;
    }

    /**
     * Menghitung bunga setiap bulan.
     */
    public function bungaBulanan(): float
    {
        $tenor = (int) $this->tenor_bulan;

        if ($tenor <= 0) {
            return 0;
        }

        $pokok = (float) $this->jumlah_pinjaman;

        if ($this->adalahKreditPokokBunga()) {
            return round(($pokok * 16) / 1000);
        }

        if ($this->adalahKreditSemester()) {
            return round(($pokok * 20) / 1000);
        }

        $bunga = $this->persentaseBunga() / 100;

        if ($this->menggunakanBungaBulanan()) {
            return $pokok * $bunga;
        }

        // Perhitungan untuk pinjaman lama.
        return ($pokok * $bunga) / $tenor;
    }

    /**
     * Menghitung total bunga selama tenor.
     */
    public function totalBunga(): float
    {
        $tenor = (int) $this->tenor_bulan;

        if ($tenor <= 0) {
            return 0;
        }

        return $this->bungaBulanan() * $tenor;
    }

    /**
     * Menghitung total kewajiban pokok dan bunga.
     */
    public function totalKewajiban(): float
    {
        return (float) $this->jumlah_pinjaman + $this->totalBunga();
    }

    /**
     * Menghitung angsuran reguler setiap bulan.
     *
     * - Kredit Semester: bunga saja (bulan 1 s/d tenor - 1).
     * - Kredit Pokok Bunga / lama: pokok + bunga.
     */
    public function angsuranBulanan(): float
    {
        if ((int) $this->tenor_bulan <= 0) {
            return 0;
        }

        if ($this->adalahKreditSemester()) {
            return $this->bungaBulanan();
        }

        return $this->pokokBulanan() + $this->bungaBulanan();
    }

    /**
     * Menghitung angsuran bulan terakhir (termasuk penyesuaian pembulatan / pokok akhir).
     */
    public function angsuranTerakhir(): float
    {
        $tenor = (int) $this->tenor_bulan;

        if ($tenor <= 0) {
            return 0;
        }

        if ($this->adalahKreditSemester()) {
            return (float) $this->jumlah_pinjaman + $this->bungaBulanan();
        }

        if ($this->adalahKreditPokokBunga()) {
            $totalKewajiban = round($this->totalKewajiban());
            $reguler = floor($totalKewajiban / $tenor);

            return $totalKewajiban - ($reguler * ($tenor - 1));
        }

        return $this->angsuranBulanan();
    }

    /**
     * Menghitung total pembayaran angsuran.
     */
    public function totalTerbayar(): float
    {
        return (float) $this->angsuran->sum('jumlah_bayar');
    }

    /**
     * Total angsuran yang sudah lewat jatuh tempo
     * tetapi belum dibayar penuh.
     */
    public function tunggakan(): int
    {
        if (!$this->sudahDisetujui()) {
            return 0;
        }

        return (int) $this->angsuran
            ->filter(fn ($a) =>
                $a->jatuh_tempo &&
                $a->jatuh_tempo->lt(now()->startOfDay())
            )
            ->sum(fn ($a) => max(
                0,
                (float) $a->jumlah_tagihan - (float) $a->jumlah_bayar
            ));
    }

    /**
     * Hari keterlambatan terlama.
     */
    public function hariTelatTerlama(): int
    {
        if (!$this->sudahDisetujui()) {
            return 0;
        }

        $palingAwal = $this->angsuran
            ->filter(fn ($a) =>
                $a->jatuh_tempo &&
                $a->jatuh_tempo->lt(now()->startOfDay()) &&
                $a->jumlah_bayar < $a->jumlah_tagihan
            )
            ->sortBy('jatuh_tempo')
            ->first();

        return $palingAwal
            ? (int) $palingAwal->jatuh_tempo
                ->copy()
                ->startOfDay()
                ->diffInDays(now()->startOfDay())
            : 0;
    }

    /**
     * Alias untuk kebutuhan COL otomatis.
     */
    public function hariTerlambat(): int
    {
        return $this->hariTelatTerlama();
    }

    /**
     * Menentukan kolektibilitas otomatis.
     */
    public function kolektibilitasOtomatis(): int
    {
        if (!$this->sudahDisetujui()) {
            return 1;
        }

        $hari = $this->hariTerlambat();

        if ($hari <= 0) {
            return 1;
        }

        if ($hari <= 90) {
            return 2;
        }

        if ($hari <= 120) {
            return 3;
        }

        if ($hari <= 180) {
            return 4;
        }

        return 5;
    }

    /**
     * Menghitung perkiraan sisa pokok pinjaman.
     *
     * Pembayaran parsial dialokasikan secara
     * proporsional antara pokok dan bunga.
     */
    public function sisaPokok(): float
    {
        if (!$this->sudahDisetujui() || (int) $this->tenor_bulan <= 0) {
            return 0;
        }

        // Khusus Kredit Semester, seluruh pokok berada di angsuran terakhir.
        if ($this->adalahKreditSemester()) {
            if ($this->angsuran->isEmpty()) {
                return round((float) $this->jumlah_pinjaman, 2);
            }

            $angsuranTerakhir = $this->angsuran->sortBy('jatuh_tempo')->last();

            if (!$angsuranTerakhir || (float) $angsuranTerakhir->jumlah_tagihan <= 0) {
                return round((float) $this->jumlah_pinjaman, 2);
            }

            $proporsiTerbayar = max(
                0,
                min(
                    1,
                    (float) $angsuranTerakhir->jumlah_bayar / (float) $angsuranTerakhir->jumlah_tagihan
                )
            );

            $pokokTerbayar = (float) $this->jumlah_pinjaman * $proporsiTerbayar;

            return round(max(0, (float) $this->jumlah_pinjaman - $pokokTerbayar), 2);
        }

        $pokokPerAngsuran = $this->pokokBulanan();
        $pokokTerbayar = 0;

        foreach ($this->angsuran as $a) {
            if ((float) $a->jumlah_tagihan <= 0) {
                continue;
            }

            $proporsiTerbayar = max(
                0,
                min(
                    1,
                    (float) $a->jumlah_bayar / (float) $a->jumlah_tagihan
                )
            );

            $pokokTerbayar += $pokokPerAngsuran * $proporsiTerbayar;
        }

        return round(
            max(0, (float) $this->jumlah_pinjaman - $pokokTerbayar),
            2
        );
    }

    /**
     * Menghitung sisa kewajiban pokok dan bunga.
     */
    public function sisaPinjaman(): float
    {
        if (!$this->sudahDisetujui()) {
            return 0;
        }

        // Gunakan jadwal angsuran yang sudah dibuat
        // agar sesuai dengan pembulatan tagihan.
        if ($this->angsuran->isNotEmpty()) {
            return (float) $this->angsuran->sum(
                fn ($a) => max(
                    0,
                    (float) $a->jumlah_tagihan - (float) $a->jumlah_bayar
                )
            );
        }

        return max(
            0,
            $this->totalKewajiban() - $this->totalTerbayar()
        );
    }
}

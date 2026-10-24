<?php

if (! function_exists('format_rp')) {
    function format_rp(float|int $nilai): string
    {
        if ($nilai >= 1_000_000_000) return 'Rp ' . number_format($nilai / 1e9, 1, ',', '.') . ' M';
        if ($nilai >= 1_000_000)     return 'Rp ' . number_format($nilai / 1e6, 1, ',', '.') . ' jt';
        if ($nilai >= 1_000)         return 'Rp ' . number_format($nilai / 1e3, 0, ',', '.') . ' rb';

        return 'Rp ' . number_format($nilai, 0, ',', '.');
    }
}

if (! function_exists('format_rp_penuh')) {
    function format_rp_penuh(float|int $nilai): string
    {
        return 'Rp ' . number_format($nilai, 0, ',', '.');
    }
}

if (! function_exists('format_pendek')) {
    function format_pendek(float|int $nilai): string
    {
        if ($nilai >= 1_000_000_000) return number_format($nilai / 1e9, 1, ',', '.') . ' M';
        if ($nilai >= 1_000_000)     return number_format($nilai / 1e6, 1, ',', '.') . ' jt';
        if ($nilai >= 1_000)         return number_format($nilai / 1e3, 0, ',', '.') . ' rb';

        return (string) $nilai;
    }
}

if (! function_exists('kelas_kategori')) {
    function kelas_kategori(?string $kategori): string
    {
        return match ($kategori) {
            'Aman'     => 'pil--aman',
            'Waspada'  => 'pil--waspada',
            'Berisiko' => 'pil--berisiko',
            default    => 'pil--netral',
        };
    }
}
